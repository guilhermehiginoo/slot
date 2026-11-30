<?php

namespace Tests\Feature\Bookings;

use App\Enums\BookingStatus;
use App\Models\{Booking, ClassGroup, Course, Slot, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class CreateBookingTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private ClassGroup $classGroup;

    private User $monitor;

    protected function setUp(): void
    {
        parent::setUp();

        config(['slot.current_semester' => '2026.2']);
        $this->travelTo('2026-12-01 12:00:00');

        $this->course     = Course::factory()->create(['code' => 'IMD0030']);
        $this->classGroup = ClassGroup::factory()->for($this->course)->create(['number' => 'T01']);
        $this->monitor    = User::factory()->create(['name' => 'Monitor Teste']);
    }

    #[TestDox('Cenário: Agendar um horário')]
    public function test_student_books_a_slot_with_subject(): void
    {
        $student = User::factory()->create();
        $slot    = $this->slot('2026-12-02 17:00:00', '2026-12-02 19:00:00', ['capacity' => 3]);

        $this->actingAs($student)
            ->from(route('courses.show', 'IMD0030'))
            ->post(route('bookings.store', $slot), ['subject' => 'Ponteiros em C'])
            ->assertRedirect(route('courses.show', 'IMD0030'))
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('bookings', [
            'slot_id' => $slot->id,
            'user_id' => $student->id,
            'subject' => 'Ponteiros em C',
            'status'  => BookingStatus::Confirmed->value,
        ]);

        $this->get(route('courses.show', 'IMD0030'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('slots.data.0.id', $slot->id)
                ->where('slots.data.0.remaining_seats', 2));
    }

    #[TestDox('Cenário: Disputa pela última vaga')]
    public function test_only_one_student_gets_the_last_seat_under_concurrency(): void
    {
        $firstStudent  = User::factory()->create();
        $secondStudent = User::factory()->create();
        $slot          = $this->slot('2026-12-02 17:00:00', '2026-12-02 19:00:00', ['capacity' => 1]);

        $transactionDepth = 0;
        Booking::creating(function () use (&$transactionDepth): void {
            $transactionDepth = DB::transactionLevel();
        });

        $this->actingAs($firstStudent)
            ->from(route('courses.show', 'IMD0030'))
            ->post(route('bookings.store', $slot), ['subject' => 'Primeira tentativa'])
            ->assertRedirect(route('courses.show', 'IMD0030'))
            ->assertSessionDoesntHaveErrors();

        $this->assertGreaterThan(0, $transactionDepth);

        $this->actingAs($secondStudent)
            ->from(route('courses.show', 'IMD0030'))
            ->post(route('bookings.store', $slot), ['subject' => 'Segunda tentativa'])
            ->assertRedirect(route('courses.show', 'IMD0030'))
            ->assertSessionHasErrors(['slot' => 'Este horário está lotado']);

        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('bookings', [
            'slot_id' => $slot->id,
            'user_id' => $firstStudent->id,
        ]);
    }

    #[TestDox('Cenário: Agendar o próprio horário')]
    public function test_monitor_cannot_book_own_slot(): void
    {
        $slot = $this->slot('2026-12-02 17:00:00', '2026-12-02 19:00:00', ['capacity' => 3]);

        $this->actingAs($this->monitor)
            ->from(route('courses.show', 'IMD0030'))
            ->post(route('bookings.store', $slot), ['subject' => 'Autoagendamento'])
            ->assertRedirect(route('courses.show', 'IMD0030'))
            ->assertSessionHasErrors(['slot' => 'Você não pode agendar o seu próprio horário']);

        $this->assertDatabaseCount('bookings', 0);
    }

    #[TestDox('Cenário: Agendamento em conflito')]
    public function test_student_cannot_book_overlapping_or_duplicate_slot(): void
    {
        $student     = User::factory()->create();
        $firstSlot   = $this->slot('2026-12-02 17:00:00', '2026-12-02 19:00:00');
        $overlapSlot = $this->slot('2026-12-02 18:00:00', '2026-12-02 20:00:00');
        $adjacent    = $this->slot('2026-12-02 19:00:00', '2026-12-02 21:00:00');

        Booking::factory()->for($firstSlot)->for($student, 'student')->create();

        $this->actingAs($student)
            ->from(route('courses.show', 'IMD0030'))
            ->post(route('bookings.store', $firstSlot))
            ->assertSessionHasErrors(['slot' => 'Você já tem um agendamento neste horário']);

        $this->post(route('bookings.store', $overlapSlot))
            ->assertSessionHasErrors(['slot' => 'Você já tem um agendamento neste horário']);

        $this->post(route('bookings.store', $adjacent))
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_cancelled_booking_or_cancelled_slot_does_not_cause_conflict(): void
    {
        $student       = User::factory()->create();
        $cancelledSlot = $this->slot('2026-12-02 17:00:00', '2026-12-02 19:00:00', ['cancelled_at' => now()]);
        $activeSlot    = $this->slot('2026-12-02 17:00:00', '2026-12-02 19:00:00');

        Booking::factory()->for($cancelledSlot)->for($student, 'student')->create();
        Booking::factory()->cancelled()->for($activeSlot)->for($student, 'student')->create();

        $this->actingAs($student)
            ->post(route('bookings.store', $activeSlot), ['subject' => '   '])
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('bookings', [
            'slot_id' => $activeSlot->id,
            'user_id' => $student->id,
            'subject' => null,
            'status'  => BookingStatus::Confirmed->value,
        ]);
    }

    public function test_validates_subject_length_slot_availability_and_archived_course(): void
    {
        $student = User::factory()->create();
        $open    = $this->slot('2026-12-02 17:00:00', '2026-12-02 19:00:00');
        $past    = $this->slot('2026-12-01 10:00:00', '2026-12-01 12:00:00');
        $closed  = $this->slot('2026-12-03 17:00:00', '2026-12-03 19:00:00', ['cancelled_at' => now()]);

        $this->post(route('bookings.store', $open))
            ->assertRedirect(route('login'));

        $this->actingAs($student)
            ->post(route('bookings.store', $open), ['subject' => str_repeat('a', 501)])
            ->assertSessionHasErrors('subject');

        $this->post(route('bookings.store', $past))
            ->assertSessionHasErrors('slot');

        $this->post(route('bookings.store', $closed))
            ->assertSessionHasErrors('slot');

        $this->course->forceFill(['archived_at' => now()])->save();

        $this->post(route('bookings.store', $open))
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function slot(string $startsAt, string $endsAt, array $attributes = []): Slot
    {
        return Slot::factory()->for($this->classGroup)->for($this->monitor, 'monitor')->create([
            'starts_at' => $startsAt,
            'ends_at'   => $endsAt,
            ...$attributes,
        ]);
    }
}
