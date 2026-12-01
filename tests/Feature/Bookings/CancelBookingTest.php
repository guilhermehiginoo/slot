<?php

namespace Tests\Feature\Bookings;

use App\Enums\BookingStatus;
use App\Models\{Booking, Slot, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class CancelBookingTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Cenário: Cancelar a tempo')]
    public function test_student_can_cancel_and_release_the_seat(): void
    {
        $booking = $this->bookingStartingIn(180);

        $this->actingAs($booking->student)
            ->from(route('bookings.index'))
            ->delete(route('bookings.destroy', $booking))
            ->assertRedirect(route('bookings.index'))
            ->assertSessionDoesntHaveErrors();

        $this->get(route('bookings.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('bookings.data.0.id', $booking->id)
            ->where('bookings.data.0.status', BookingStatus::Cancelled->value));

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store', $booking->slot))
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseCount('bookings', 2);
    }

    #[TestDox('Cenário: Cancelar tarde demais')]
    public function test_student_cannot_cancel_after_deadline(): void
    {
        $booking = $this->bookingStartingIn(119);

        $this->actingAs($booking->student)
            ->from(route('bookings.index'))
            ->delete(route('bookings.destroy', $booking))
            ->assertSessionHasErrors(['booking' => 'Agendamentos só podem ser cancelados até 2 horas antes']);

        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    public function test_configured_deadline_includes_the_exact_limit(): void
    {
        config(['bookings.cancellation_notice_hours' => 3]);
        $atLimit = $this->bookingStartingIn(180);
        $tooLate = $this->bookingStartingIn(179);

        $this->actingAs($tooLate->student)
            ->delete(route('bookings.destroy', $tooLate))
            ->assertSessionHasErrors(['booking' => 'Agendamentos só podem ser cancelados até 3 horas antes']);

        $this->actingAs($atLimit->student)
            ->delete(route('bookings.destroy', $atLimit))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame(BookingStatus::Cancelled, $atLimit->refresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $tooLate->refresh()->status);
    }

    public function test_another_user_cannot_cancel_the_booking(): void
    {
        $booking = $this->bookingStartingIn(180);

        $this->actingAs(User::factory()->create())
            ->delete(route('bookings.destroy', $booking))
            ->assertForbidden();

        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    public function test_a_booking_that_is_no_longer_confirmed_cannot_be_cancelled(): void
    {
        $booking = $this->bookingStartingIn(180);
        $booking->update(['status' => BookingStatus::Attended]);

        $this->actingAs($booking->student)
            ->delete(route('bookings.destroy', $booking))
            ->assertSessionHasErrors('booking');

        $this->assertSame(BookingStatus::Attended, $booking->refresh()->status);
    }

    public function test_a_booking_of_a_slot_cancelled_by_the_monitor_cannot_be_cancelled(): void
    {
        $booking = $this->bookingStartingIn(180);
        $booking->slot->update(['cancelled_at' => now()]);

        $this->actingAs($booking->student)
            ->delete(route('bookings.destroy', $booking))
            ->assertSessionHasErrors(['booking' => 'Este horário já foi cancelado pelo monitor.']);

        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    private function bookingStartingIn(int $minutes): Booking
    {
        $this->travelTo('2026-12-01 12:00:00');

        $slot = Slot::factory()->create([
            'starts_at' => now()->addMinutes($minutes),
            'ends_at'   => now()->addMinutes($minutes + 60),
            'capacity'  => 1,
        ]);

        return Booking::factory()->for($slot)->create();
    }
}
