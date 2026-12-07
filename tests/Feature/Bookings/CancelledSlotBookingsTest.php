<?php

namespace Tests\Feature\Bookings;

use App\Actions\Monitoring\RemoveClassMonitor;
use App\Enums\BookingStatus;
use App\Models\{Booking, ClassGroup, Slot, User};
use App\Notifications\BookingChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class CancelledSlotBookingsTest extends TestCase
{
    use RefreshDatabase;

    private User $professor;

    private User $monitor;

    private ClassGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-01 12:00:00');
        $this->professor = User::factory()->professor()->create();
        $this->monitor   = User::factory()->create();
        $this->group     = ClassGroup::factory()->create();
        $this->group->professors()->attach($this->professor);
        $this->group->monitors()->attach($this->monitor, ['appointed_by' => $this->professor->id, 'appointed_at' => now()->subMonth()]);
    }

    #[TestDox('Cenário: Monitor cancela horário com agendamentos')]
    public function test_cancelling_a_slot_cancels_its_confirmed_bookings(): void
    {
        Notification::fake();
        $slot     = $this->slot($this->group, '2026-12-07 17:00:00');
        $bookings = Booking::factory()->count(2)->for($slot)->create();

        $this->actingAs($this->monitor)
            ->delete(route('monitor.slots.destroy', $slot))
            ->assertRedirect();

        foreach ($bookings as $booking) {
            $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
            Notification::assertSentToTimes($booking->student, BookingChanged::class, 1);
        }

        Notification::assertCount(2);
    }

    #[TestDox('Cenário: Remover o monitor cancela os agendamentos dos horários futuros')]
    public function test_removing_the_monitor_cancels_the_bookings_of_future_slots(): void
    {
        Notification::fake();
        $future           = $this->slot($this->group, '2026-12-07 17:00:00');
        $futureBookings   = Booking::factory()->count(2)->for($future)->create();
        $alreadyCancelled = Booking::factory()->cancelled()->for($future)->create();
        $past             = $this->slot($this->group, '2026-11-20 17:00:00');
        $attended         = Booking::factory()->for($past)->create(['status' => BookingStatus::Attended]);
        $otherGroup       = ClassGroup::factory()->create();
        $otherSlot        = $this->slot($otherGroup, '2026-12-08 17:00:00');
        $otherBooking     = Booking::factory()->for($otherSlot)->create();

        $this->actingAs($this->professor)
            ->delete(route('professor.class-groups.monitors.destroy', [$this->group, $this->monitor]))
            ->assertRedirect();

        $this->assertNotNull($future->refresh()->cancelled_at);

        foreach ($futureBookings as $booking) {
            $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
            Notification::assertSentToTimes($booking->student, BookingChanged::class, 1);
        }

        Notification::assertNotSentTo($alreadyCancelled->student, BookingChanged::class);
        $this->assertNull($past->refresh()->cancelled_at);
        $this->assertSame(BookingStatus::Attended, $attended->refresh()->status);
        $this->assertNull($otherSlot->refresh()->cancelled_at);
        $this->assertSame(BookingStatus::Confirmed, $otherBooking->refresh()->status);
        Notification::assertCount(2);

        app(RemoveClassMonitor::class)->handle($this->group, $this->monitor);

        Notification::assertCount(2);
    }

    #[TestDox('Cenário: Agendamentos antigos de horários cancelados')]
    public function test_the_migration_cancels_confirmed_bookings_of_cancelled_slots(): void
    {
        $cancelledSlot = $this->slot($this->group, '2026-12-07 17:00:00');
        $cancelledSlot->update(['cancelled_at' => now()]);
        $stuck    = Booking::factory()->for($cancelledSlot)->create();
        $attended = Booking::factory()->for($cancelledSlot)->create(['status' => BookingStatus::Attended]);
        $active   = Booking::factory()->for($this->slot($this->group, '2026-12-08 17:00:00'))->create();

        $migration = require database_path('migrations/2026_12_07_000000_cancel_confirmed_bookings_of_cancelled_slots.php');
        $migration->up();

        $this->assertSame(BookingStatus::Cancelled, $stuck->refresh()->status);
        $this->assertSame(BookingStatus::Attended, $attended->refresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $active->refresh()->status);
    }

    #[TestDox('Cenário: O aluno vê quem cancelou')]
    public function test_my_bookings_tell_slot_cancellations_apart(): void
    {
        $student            = User::factory()->create();
        $cancelledByMonitor = $this->slot($this->group, '2026-12-07 17:00:00');
        Booking::factory()->for($cancelledByMonitor)->for($student, 'student')->create();
        $this->actingAs($this->monitor)->delete(route('monitor.slots.destroy', $cancelledByMonitor));
        Booking::factory()->cancelled()->for($this->slot($this->group, '2026-12-08 17:00:00'))->for($student, 'student')->create();

        $this->actingAs($student)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('bookings.data.0.status', 'cancelled')
                ->where('bookings.data.0.slot.cancelled', true)
                ->where('bookings.data.1.status', 'cancelled')
                ->where('bookings.data.1.slot.cancelled', false));
    }

    private function slot(ClassGroup $group, string $startsAt): Slot
    {
        return Slot::factory()->for($group)->for($this->monitor, 'monitor')->create([
            'starts_at' => $startsAt,
            'ends_at'   => now()->parse($startsAt)->addHours(2),
        ]);
    }
}
