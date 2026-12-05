<?php

namespace Tests\Feature\Bookings;

use App\Enums\BookingStatus;
use App\Models\{Booking, Slot, User};
use App\Notifications\BookingChanged;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class BookingNotificationsTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Cenário: Aluno reserva uma vaga')]
    public function test_monitor_is_notified_when_student_books(): void
    {
        Notification::fake();
        $slot    = Slot::factory()->create(['capacity' => 1]);
        $student = User::factory()->create();

        $this->actingAs($student)->post(route('bookings.store', $slot))->assertSessionDoesntHaveErrors();
        $this->actingAs(User::factory()->create())->post(route('bookings.store', $slot))->assertSessionHasErrors('slot');

        Notification::assertSentTo($slot->monitor, BookingChanged::class, function (BookingChanged $notice, array $channels) use ($slot): bool {
            $mail = $notice->toMail($slot->monitor);

            return $notice instanceof ShouldQueue
                && $notice->afterCommit === true
                && $channels === ['mail']
                && $mail->subject === 'Novo agendamento de monitoria'
                && str_contains(implode(' ', $mail->introLines), $slot->classGroup->course->code);
        });
        Notification::assertCount(1);
    }

    #[TestDox('Cenário: Aluno cancela o agendamento')]
    public function test_monitor_is_only_notified_once_when_student_cancels(): void
    {
        Notification::fake();
        $booking = Booking::factory()->create();

        $this->actingAs($booking->student)
            ->delete(route('bookings.destroy', $booking))
            ->assertSessionDoesntHaveErrors();
        $this->delete(route('bookings.destroy', $booking))->assertSessionHasErrors('booking');

        Notification::assertSentTo($booking->slot->monitor, BookingChanged::class, fn (BookingChanged $notice): bool => $notice->toMail($booking->slot->monitor)->subject === 'Agendamento de monitoria cancelado');
        Notification::assertCount(1);
    }

    #[TestDox('Cenário: Monitor cancela um horário com reservas')]
    public function test_slot_cancellation_notifies_only_students_with_confirmed_bookings(): void
    {
        Notification::fake();
        $slot      = Slot::factory()->create();
        $confirmed = Booking::factory()->count(2)->for($slot)->create();
        $cancelled = Booking::factory()->cancelled()->for($slot)->create();
        $attended  = Booking::factory()->for($slot)->create(['status' => BookingStatus::Attended]);
        $url       = route('monitor.slots.destroy', $slot);

        $this->actingAs(User::factory()->create())->delete($url)->assertForbidden();
        $this->actingAs($slot->monitor)->delete($url)->assertRedirect();
        $this->delete($url)->assertRedirect();

        foreach ($confirmed as $booking) {
            $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
            Notification::assertSentTo($booking->student, BookingChanged::class, fn (BookingChanged $notice): bool => $notice->toMail($booking->student)->subject === 'Horário de monitoria cancelado');
        }

        $this->assertSame(BookingStatus::Attended, $attended->refresh()->status);
        Notification::assertNotSentTo($attended->student, BookingChanged::class);
        Notification::assertNotSentTo($cancelled->student, BookingChanged::class);
        Notification::assertCount(2);
    }
}
