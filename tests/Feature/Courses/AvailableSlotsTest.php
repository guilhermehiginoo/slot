<?php

namespace Tests\Feature\Courses;

use App\Models\{Booking, ClassGroup, Course, Slot, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AvailableSlotsTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private ClassGroup $t01;

    private ClassGroup $t02;

    protected function setUp(): void
    {
        parent::setUp();

        config(['slot.current_semester' => '2026.2']);
        $this->travelTo('2026-12-01 12:00:00');

        $this->course = Course::factory()->create(['code' => 'IMD0030']);
        $this->t01    = ClassGroup::factory()->for($this->course)->create(['number' => 'T01']);
        $this->t02    = ClassGroup::factory()->for($this->course)->create(['number' => 'T02']);
    }

    #[TestDox('Cenário: Horários na página da disciplina')]
    public function test_lists_the_slots_of_every_class_group_by_start(): void
    {
        $joao   = User::factory()->create(['name' => 'João Silva']);
        $marina = User::factory()->create(['name' => 'Marina Santos']);
        $later  = $this->slot($this->t01, $joao, '2026-12-03 19:00:00', ['location' => 'Sala A101', 'capacity' => 5]);
        $sooner = $this->slot($this->t02, $marina, '2026-12-02 17:00:00', ['location' => 'Google Meet', 'capacity' => 3]);

        $this->actingAs(User::factory()->create())
            ->get(route('courses.show', 'IMD0030'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('courses/show')
                ->has('slots.data', 2)
                ->has('slots.data.0', fn (Assert $slot) => $slot
                    ->where('id', $sooner->id)
                    ->where('monitor', 'Marina Santos')
                    ->where('class_group', 'T02')
                    ->where('starts_at', '2026-12-02T14:00:00-03:00')
                    ->where('ends_at', '2026-12-02T16:00:00-03:00')
                    ->where('location', 'Google Meet')
                    ->where('capacity', 3)
                    ->where('remaining_seats', 3))
                ->where('slots.data.1.id', $later->id)
                ->where('slots.data.1.class_group', 'T01'));
    }

    #[TestDox('Cenário: Horários lotados')]
    public function test_full_slots_have_no_remaining_seats(): void
    {
        $monitor = User::factory()->create();
        $full    = $this->slot($this->t01, $monitor, '2026-12-02 17:00:00', ['capacity' => 2]);
        $open    = $this->slot($this->t01, $monitor, '2026-12-03 17:00:00', ['capacity' => 3]);
        Booking::factory()->count(2)->for($full)->create();
        Booking::factory()->cancelled()->for($full)->create();
        Booking::factory()->for($open)->create();
        Booking::factory()->cancelled()->for($open)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('courses.show', 'IMD0030'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('slots.data.0.id', $full->id)
                ->where('slots.data.0.capacity', 2)
                ->where('slots.data.0.remaining_seats', 0)
                ->where('slots.data.1.id', $open->id)
                ->where('slots.data.1.remaining_seats', 2));
    }

    #[TestDox('Cenário: Só horários futuros e ativos do semestre atual')]
    public function test_hides_past_cancelled_and_other_semester_slots(): void
    {
        $monitor  = User::factory()->create();
        $previous = ClassGroup::factory()->for($this->course)->create(['semester' => '2026.1', 'number' => 'T01']);
        $other    = ClassGroup::factory()->create();

        $this->slot($this->t01, $monitor, '2026-12-01 11:00:00');
        $this->slot($this->t01, $monitor, '2026-12-02 17:00:00', ['cancelled_at' => now()]);
        $this->slot($previous, $monitor, '2026-12-02 17:00:00');
        $this->slot($other, $monitor, '2026-12-02 17:00:00');
        $visible = $this->slot($this->t01, $monitor, '2026-12-01 12:30:00');

        $this->actingAs(User::factory()->create())
            ->get(route('courses.show', 'IMD0030'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('slots.data', 1)
                ->where('slots.data.0.id', $visible->id));
    }

    public function test_slots_come_15_per_page(): void
    {
        $monitor = User::factory()->create();

        foreach (range(1, 16) as $day) {
            $this->slot($this->t01, $monitor, sprintf('2026-12-%02d 17:00:00', $day + 1));
        }

        $this->actingAs(User::factory()->create())
            ->get(route('courses.show', 'IMD0030'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('slots.data', 15)
                ->where('slots.total', 16)
                ->where('slots.data.0.starts_at', '2026-12-02T14:00:00-03:00'));
    }

    public function test_slots_never_carry_emails(): void
    {
        $this->slot($this->t01, User::factory()->create(), '2026-12-02 17:00:00');

        $response = $this->actingAs(User::factory()->create())->get(route('courses.show', 'IMD0030'));

        $this->assertStringNotContainsString('@', json_encode($response->viewData('page')['props']['slots']));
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
