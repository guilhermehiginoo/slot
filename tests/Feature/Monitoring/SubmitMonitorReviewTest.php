<?php

namespace Tests\Feature\Monitoring;

use App\Enums\BookingStatus;
use App\Models\{Booking, ClassGroup, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Schema};
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class SubmitMonitorReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $monitor;

    private ClassGroup $group;

    private Booking $booking;

    private int $classMonitorId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-01 01:00:00', 'UTC'));
        $this->student = User::factory()->create();
        $this->monitor = User::factory()->create();
        $professor     = User::factory()->professor()->create();
        $this->group   = ClassGroup::factory()->create();

        $this->classMonitorId = DB::table('class_monitor')->insertGetId([
            'class_group_id' => $this->group->id,
            'user_id'        => $this->monitor->id,
            'appointed_by'   => $professor->id,
            'appointed_at'   => now(),
        ]);

        $this->booking = $this->createBooking(
            CarbonImmutable::parse('2026-11-30 22:00:00', 'UTC'),
            CarbonImmutable::parse('2026-11-30 23:00:00', 'UTC'),
        );
    }

    #[TestDox('Cenário: Avaliar monitor após atendimento no mês corrente')]
    public function test_student_can_submit_an_anonymous_review_after_a_completed_booking(): void
    {
        $this->actingAs($this->student)->get(route('bookings.index'))
            ->assertInertia(fn (Assert $page) => $page->where('bookings.data.0.can_review', true));

        $response = $this->actingAs($this->student)
            ->from(route('bookings.index'))
            ->post(route('monitor.reviews.store', $this->booking), [
                'rating'            => 5,
                'comment'           => 'Explicou muito bem',
                'confirm_anonymity' => 'yes',
            ]);

        $response
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('inertia.flash_data.toast.message', 'Avaliação enviada');

        $this->assertDatabaseHas('monitor_review_receipts', [
            'user_id'          => $this->student->id,
            'class_monitor_id' => $this->classMonitorId,
            'month'            => '2026-11',
        ]);
        $this->assertDatabaseHas('monitor_reviews', [
            'class_monitor_id' => $this->classMonitorId,
            'month'            => '2026-11',
            'rating'           => 5,
            'comment'          => 'Explicou muito bem',
        ]);
        $this->assertSame(
            ['id', 'class_monitor_id', 'month', 'rating', 'comment'],
            Schema::getColumnListing('monitor_reviews'),
        );
        $this->assertSame(
            ['user_id', 'class_monitor_id', 'month'],
            Schema::getColumnListing('monitor_review_receipts'),
        );

        $this->get(route('bookings.index'))->assertInertia(fn (Assert $page) => $page
            ->where('bookings.data.0.can_review', false));
    }

    #[TestDox('Cenário: Avaliar o mesmo monitor duas vezes no mesmo mês')]
    public function test_student_cannot_submit_two_reviews_for_the_same_monitor_in_one_month(): void
    {
        $this->actingAs($this->student)->post(route('monitor.reviews.store', $this->booking), [
            'rating'            => 5,
            'confirm_anonymity' => 'yes',
        ])->assertRedirect();

        $this->actingAs($this->student)
            ->from(route('bookings.index'))
            ->post(route('monitor.reviews.store', $this->booking), [
                'rating'            => 4,
                'confirm_anonymity' => 'yes',
            ])
            ->assertSessionHasErrors([
                'rating' => 'Você já avaliou esta monitoria este mês',
            ]);

        $this->assertDatabaseCount('monitor_review_receipts', 1);
        $this->assertDatabaseCount('monitor_reviews', 1);
    }

    #[TestDox('Cenário: Avaliar novamente no mês seguinte após novo atendimento')]
    public function test_student_can_submit_another_review_in_the_next_month_after_a_new_booking(): void
    {
        $this->actingAs($this->student)->post(route('monitor.reviews.store', $this->booking), [
            'rating'            => 5,
            'confirm_anonymity' => 'yes',
        ])->assertRedirect();

        $this->travelTo(CarbonImmutable::parse('2026-12-15 12:00:00', 'UTC'));
        $decemberBooking = $this->createBooking(
            CarbonImmutable::parse('2026-12-10 10:00:00', 'UTC'),
            CarbonImmutable::parse('2026-12-10 11:00:00', 'UTC'),
        );

        $this->actingAs($this->student)
            ->post(route('monitor.reviews.store', $decemberBooking), [
                'rating'            => 4,
                'confirm_anonymity' => 'yes',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('monitor_review_receipts', [
            'user_id'          => $this->student->id,
            'class_monitor_id' => $this->classMonitorId,
            'month'            => '2026-12',
        ]);
        $this->assertDatabaseCount('monitor_review_receipts', 2);
        $this->assertDatabaseCount('monitor_reviews', 2);
    }

    #[TestDox('Cenário: Tentar avaliar sem atendimento concluído no mês corrente')]
    public function test_student_without_a_completed_booking_in_the_current_month_is_forbidden(): void
    {
        $this->booking->update(['status' => BookingStatus::Cancelled]);

        $futureBooking = $this->createBooking(
            CarbonImmutable::parse('2026-12-02 10:00:00', 'UTC'),
            CarbonImmutable::parse('2026-12-02 11:00:00', 'UTC'),
        );

        $response = $this->actingAs($this->student)
            ->post(route('monitor.reviews.store', $futureBooking), ['rating' => 5]);
        $response->assertForbidden();

        $this->actingAs($this->student)
            ->post(route('monitor.reviews.store', $this->booking), ['rating' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('monitor_review_receipts', 0);
        $this->assertDatabaseCount('monitor_reviews', 0);
    }

    private function createBooking(CarbonImmutable $startsAt, CarbonImmutable $endsAt): Booking
    {
        $slot = Slot::factory()->create([
            'class_group_id' => $this->group->id,
            'monitor_id'     => $this->monitor->id,
            'starts_at'      => $startsAt,
            'ends_at'        => $endsAt,
        ]);

        return Booking::factory()->create([
            'slot_id' => $slot->id,
            'user_id' => $this->student->id,
        ]);
    }
}
