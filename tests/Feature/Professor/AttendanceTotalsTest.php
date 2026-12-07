<?php

namespace Tests\Feature\Professor;

use App\Enums\BookingStatus;
use App\Models\{Booking, ClassGroup, ClassMonitor, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AttendanceTotalsTest extends TestCase
{
    use RefreshDatabase;

    private User $professor;

    private User $monitor;

    private ClassGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-06 12:00:00', 'UTC'));
        $this->professor = User::factory()->professor()->create();
        $this->monitor   = User::factory()->create(['name' => 'Monitor A']);
        $this->group     = ClassGroup::factory()->create();
        $this->group->professors()->attach($this->professor);
        $this->appoint($this->monitor);
    }

    #[TestDox('Cenário: Registrar presença depois do término')]
    public function test_professor_total_tracks_recording_correction_and_repetition(): void
    {
        $booking = $this->book($this->monitor, $this->group, BookingStatus::Confirmed);
        $this->assertMonitorTotal(0);

        foreach ([['attended', 1], ['no_show', 0], ['attended', 1], ['attended', 1]] as [$status, $total]) {
            $this->actingAs($this->monitor)->patch('/monitorias/presencas/' . $booking->id, ['status' => $status])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertMonitorTotal($total);
        }

        $this->assertDatabaseCount('bookings', 1);
    }

    #[TestDox('Cenário: Isolar totais por turma e monitor')]
    public function test_totals_exclude_other_classes_monitors_cancellations_and_future_sessions(): void
    {
        $other = User::factory()->create(['name' => 'Monitor B']);
        $this->appoint($other);
        $otherGroup = ClassGroup::factory()->create();
        $this->book($this->monitor, $this->group);
        $this->book($this->monitor, $this->group);
        $this->book($other, $this->group);
        $this->book($this->monitor, $otherGroup);
        $this->book($this->monitor, $this->group, BookingStatus::NoShow);
        $this->book($this->monitor, $this->group, BookingStatus::Confirmed);
        $this->book($this->monitor, $this->group, BookingStatus::Cancelled);
        $this->book($this->monitor, $this->group, slotAttributes: ['cancelled_at' => now()]);
        $this->book($this->monitor, $this->group, slotAttributes: ['starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);

        $this->actingAs($this->professor)->get($this->path())->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('monitors', 2)
                ->where('monitors.0.id', $this->monitor->id)->where('monitors.0.attendance_count', 2)
                ->where('monitors.1.id', $other->id)->where('monitors.1.attendance_count', 1));
    }

    public function test_zero_removal_and_reappointment_preserve_history(): void
    {
        $this->assertMonitorTotal(0);
        $this->book($this->monitor, $this->group);
        $this->group->monitors()->updateExistingPivot($this->monitor->id, ['removed_at' => now()]);
        $this->actingAs($this->professor)->get($this->path())->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('monitors', 0));
        $this->assertDatabaseCount('bookings', 1);

        ClassMonitor::query()->where('class_group_id', $this->group->id)->where('user_id', $this->monitor->id)
            ->update(['removed_at' => null, 'appointed_at' => now()]);
        $this->assertMonitorTotal(1);
    }

    public function test_only_professors_of_the_class_can_read_totals(): void
    {
        $this->book($this->monitor, $this->group);
        $this->get($this->path())->assertRedirect(route('login'));

        foreach ([User::factory()->professor()->create(), User::factory()->admin()->create(), $this->monitor] as $outsider) {
            $this->actingAs($outsider)->get($this->path())->assertForbidden();
        }
    }

    private function appoint(User $monitor): void
    {
        $this->group->monitors()->attach($monitor, ['appointed_by' => $this->professor->id, 'appointed_at' => now()->subMonth()]);
    }

    private function assertMonitorTotal(int $total): void
    {
        $this->actingAs($this->professor)->get($this->path())->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('professor/class-groups/show')
                ->where('monitors.0.id', $this->monitor->id)->where('monitors.0.attendance_count', $total));
    }

    /** @param array<string, mixed> $slotAttributes */
    private function book(User $monitor, ClassGroup $group, BookingStatus $status = BookingStatus::Attended, array $slotAttributes = []): Booking
    {
        $slot = Slot::factory()->for($group)->for($monitor, 'monitor')->create([
            'starts_at' => now()->subHours(2), 'ends_at' => now()->subHour(), ...$slotAttributes,
        ]);

        return Booking::factory()->for($slot)->create(['status' => $status]);
    }

    private function path(): string
    {
        return '/professor/turmas/' . $this->group->id;
    }
}
