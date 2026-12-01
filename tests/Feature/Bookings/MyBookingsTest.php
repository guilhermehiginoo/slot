<?php

namespace Tests\Feature\Bookings;

use App\Enums\BookingStatus;
use App\Models\{Booking, ClassGroup, Course, Slot, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MyBookingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_own_bookings_ordered_without_other_users_bookings(): void
    {
        $this->travelTo('2026-12-01 12:00:00');

        $student = User::factory()->create();
        $other   = User::factory()->create();
        $monitor = User::factory()->create(['name' => 'Marina Santos']);
        $course  = Course::factory()->create(['code' => 'IMD0030', 'name' => 'Linguagem de Programação I']);
        $group   = ClassGroup::factory()->for($course)->create(['number' => 'T01']);

        $laterSlot  = $this->slot($group, $monitor, '2026-12-05 17:00:00', ['location' => 'Sala A204']);
        $soonerSlot = $this->slot($group, $monitor, '2026-12-02 17:00:00', ['location' => 'Google Meet']);

        $laterBooking  = Booking::factory()->cancelled()->for($laterSlot)->for($student, 'student')->create(['subject' => null]);
        $soonerBooking = Booking::factory()->for($soonerSlot)->for($student, 'student')->create(['subject' => 'Ponteiros em C']);
        Booking::factory()->for($soonerSlot)->for($other, 'student')->create(['subject' => 'Outro aluno']);

        $this->actingAs($student)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/index')
                ->has('bookings.data', 2)
                ->has('bookings.data.0', fn (Assert $booking) => $booking
                    ->where('id', $soonerBooking->id)
                    ->where('subject', 'Ponteiros em C')
                    ->where('status', BookingStatus::Confirmed->value)
                    ->where('can_review', false)
                    ->where('slot.id', $soonerSlot->id)
                    ->where('slot.starts_at', '2026-12-02T14:00:00-03:00')
                    ->where('slot.ends_at', '2026-12-02T16:00:00-03:00')
                    ->where('slot.location', 'Google Meet')
                    ->where('slot.cancelled', false)
                    ->where('slot.monitor', 'Marina Santos')
                    ->where('slot.class_group', 'T01')
                    ->where('slot.course.code', 'IMD0030')
                    ->where('slot.course.name', 'Linguagem de Programação I'))
                ->where('bookings.data.1.id', $laterBooking->id)
                ->where('bookings.data.1.status', BookingStatus::Cancelled->value)
                ->where('bookings.data.1.subject', null)
                ->where('bookings.data.1.can_review', false));
    }

    public function test_bookings_are_paginated_15_per_page(): void
    {
        $student = User::factory()->create();
        $monitor = User::factory()->create();
        $group   = ClassGroup::factory()->create();

        foreach (range(1, 16) as $day) {
            $slot = $this->slot($group, $monitor, sprintf('2026-12-%02d 17:00:00', $day + 1));
            Booking::factory()->for($slot)->for($student, 'student')->create();
        }

        $this->actingAs($student)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings.data', 15)
                ->where('bookings.total', 16));
    }

    public function test_bookings_require_authentication_and_never_carry_emails(): void
    {
        $this->get(route('bookings.index'))->assertRedirect(route('login'));

        $student = User::factory()->create();
        $slot    = $this->slot(ClassGroup::factory()->create(), User::factory()->create(), '2026-12-02 17:00:00');
        Booking::factory()->for($slot)->for($student, 'student')->create();

        $response = $this->actingAs($student)->get(route('bookings.index'));

        $this->assertStringNotContainsString('@', json_encode($response->viewData('page')['props']['bookings']));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function slot(ClassGroup $classGroup, User $monitor, string $startsAt, array $attributes = []): Slot
    {
        return Slot::factory()->for($classGroup)->for($monitor, 'monitor')->create([
            'starts_at' => $startsAt,
            'ends_at'   => now()->parse($startsAt)->addHours(2),
            ...$attributes,
        ]);
    }
}
