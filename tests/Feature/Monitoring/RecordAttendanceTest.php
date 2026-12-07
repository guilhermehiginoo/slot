<?php

namespace Tests\Feature\Monitoring;

use App\Enums\{BookingStatus, Role};
use App\Models\{Booking, ClassGroup, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RecordAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $monitor;

    private ClassGroup $group;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-06 12:00:00', 'UTC'));
        $this->monitor = User::factory()->create();
        $this->group   = ClassGroup::factory()->create();
        $this->group->monitors()->attach($this->monitor->id, [
            'appointed_by' => $this->monitor->id,
            'appointed_at' => now()->subMonth(),
        ]);
        $this->booking = Booking::factory()->for(Slot::factory()->for($this->group)->for($this->monitor, 'monitor')->create([
            'starts_at' => now()->subHours(2),
            'ends_at'   => now()->subHour(),
        ]))->create();
    }

    #[TestDox('Cenário: Registrar presença depois do término')]
    public function test_owner_records_attendance_at_the_exact_end(): void
    {
        $this->booking->slot()->update(['ends_at' => now()]);

        $this->actingAs($this->monitor)->from('/monitorias/presencas')
            ->patch($this->path(), ['status' => 'attended'])
            ->assertRedirect('/monitorias/presencas')
            ->assertInertiaFlash('toast.message', 'Presença salva.');

        $this->assertSame(BookingStatus::Attended, $this->booking->refresh()->status);
    }

    #[TestDox('Cenário: Registrar falta e corrigir marcação')]
    public function test_owner_can_correct_both_states_without_creating_bookings(): void
    {
        foreach ([BookingStatus::NoShow, BookingStatus::Attended, BookingStatus::NoShow] as $status) {
            $this->actingAs($this->monitor)->patch($this->path(), ['status' => $status->value])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($status, $this->booking->refresh()->status);
        }

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_repeating_a_mark_is_idempotent(): void
    {
        $this->actingAs($this->monitor)->patch($this->path(), ['status' => 'attended'])->assertRedirect();
        $updatedAt = $this->booking->refresh()->getRawOriginal('updated_at');
        $this->travel(1)->minutes();

        $this->patch($this->path(), ['status' => 'attended'])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame($updatedAt, $this->booking->refresh()->getRawOriginal('updated_at'));
        $this->assertDatabaseCount('bookings', 1);
    }

    #[TestDox('Cenário: Rejeitar marcação não autorizada ou prematura')]
    public function test_future_or_in_progress_sessions_cannot_be_marked(): void
    {
        foreach ([now()->addSecond(), now()->addDay()] as $end) {
            $this->booking->slot()->update(['starts_at' => $end->subHour(), 'ends_at' => $end]);
            $this->actingAs($this->monitor)->patch($this->path(), ['status' => 'attended'])
                ->assertSessionHasErrors('status');
            $this->assertSame(BookingStatus::Confirmed, $this->booking->refresh()->status);
        }
    }

    public function test_cancellation_of_booking_or_slot_is_preserved(): void
    {
        $this->booking->update(['status' => BookingStatus::Cancelled]);
        $this->actingAs($this->monitor)->patch($this->path(), ['status' => 'attended'])
            ->assertSessionHasErrors('status');
        $this->assertSame(BookingStatus::Cancelled, $this->booking->refresh()->status);

        $this->booking->update(['status' => BookingStatus::Confirmed]);
        $this->booking->slot()->update(['cancelled_at' => now()]);
        $this->patch($this->path(), ['status' => 'no_show'])->assertSessionHasErrors('status');
        $this->assertSame(BookingStatus::Confirmed, $this->booking->refresh()->status);
    }

    public function test_guests_and_unverified_monitors_cannot_mark(): void
    {
        $this->patch($this->path(), ['status' => 'attended'])->assertRedirect(route('login'));
        $this->monitor->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($this->monitor)->patch($this->path(), ['status' => 'attended'])
            ->assertRedirect(route('verification.notice'));
        $this->assertSame(BookingStatus::Confirmed, $this->booking->refresh()->status);
    }

    public function test_only_the_active_student_monitor_owner_can_mark(): void
    {
        $otherMonitor = User::factory()->create();
        $this->group->monitors()->attach($otherMonitor->id, [
            'appointed_by' => $this->monitor->id,
            'appointed_at' => now(),
        ]);

        foreach ([$otherMonitor, User::factory()->create(), User::factory()->create(['role' => Role::Professor]), User::factory()->create(['role' => Role::Admin])] as $outsider) {
            $this->actingAs($outsider)->patch($this->path(), ['status' => 'attended'])->assertForbidden();
        }

        foreach ([Role::Professor, Role::Admin] as $role) {
            $this->monitor->forceFill(['role' => $role])->save();
            $this->actingAs($this->monitor)->patch($this->path(), ['status' => 'attended'])->assertForbidden();
        }
        $this->monitor->forceFill(['role' => Role::Student])->save();

        $this->group->monitors()->updateExistingPivot($this->monitor->id, ['removed_at' => now()]);
        $this->actingAs($this->monitor)->patch($this->path(), ['status' => 'attended'])->assertForbidden();
        $this->assertSame(BookingStatus::Confirmed, $this->booking->refresh()->status);
    }

    public function test_confirmed_cancelled_and_invalid_targets_are_rejected(): void
    {
        foreach (['confirmed', 'cancelled', 'invalid', null, ['attended']] as $status) {
            $this->actingAs($this->monitor)->patch($this->path(), ['status' => $status])
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(BookingStatus::Confirmed, $this->booking->refresh()->status);
    }

    #[TestDox('Cenário: Preservar a avaliação antes da marcação')]
    public function test_a_later_no_show_never_deletes_or_identifies_an_existing_review(): void
    {
        $student = $this->booking->student;
        $this->actingAs($student)->post(route('monitor.reviews.store', $this->booking), [
            'rating'            => 5,
            'comment'           => 'Explicação clara.',
            'confirm_anonymity' => 'yes',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $review = DB::table('monitor_reviews')->first();

        $this->actingAs($this->monitor)->patch($this->path(), ['status' => 'no_show'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertEquals($review, DB::table('monitor_reviews')->first());
        $this->assertDatabaseCount('monitor_reviews', 1);
        $this->assertDatabaseCount('monitor_review_receipts', 1);
        $this->actingAs($student)->post(route('monitor.reviews.store', $this->booking), [
            'rating'            => 4,
            'confirm_anonymity' => 'yes',
        ])->assertForbidden();
    }

    private function path(): string
    {
        return '/monitorias/presencas/' . $this->booking->id;
    }
}
