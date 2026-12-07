<?php

namespace Tests\Feature\Monitoring;

use App\Enums\{BookingStatus, Role};
use App\Models\{Booking, ClassGroup, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class PastAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $monitor;

    private ClassGroup $group;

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
    }

    #[TestDox('Cenário: Lista encerrada respeita término, cancelamento e vínculo ativo')]
    public function test_only_own_ended_active_appointments_are_listed(): void
    {
        $pending  = $this->book();
        $attended = $this->book(['ends_at' => now()->subMinutes(30)], BookingStatus::Attended);
        $absent   = $this->book(['ends_at' => now()], BookingStatus::NoShow);
        $this->book(['starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
        $this->book(['ends_at' => now()->addSecond()]);
        $this->book([], BookingStatus::Cancelled);
        $this->book(['cancelled_at' => now()], BookingStatus::Attended);
        $this->book(['monitor_id' => User::factory()->create()->id]);
        $removed = ClassGroup::factory()->create();
        $removed->monitors()->attach($this->monitor->id, [
            'appointed_by' => $this->monitor->id,
            'appointed_at' => now()->subMonth(),
            'removed_at'   => now(),
        ]);
        $this->book(['class_group_id' => $removed->id]);

        $this->actingAs($this->monitor)->get('/monitorias/presencas')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('monitoring/attendance/index')
                ->where('appointments.total', 3)
                ->where('appointments.data.0.id', $absent->id)
                ->where('appointments.data.0.status', 'no_show')
                ->where('appointments.data.1.id', $attended->id)
                ->where('appointments.data.2.id', $pending->id));
    }

    public function test_student_props_are_minimal_and_never_include_email(): void
    {
        $this->book();

        $this->actingAs($this->monitor)->get('/monitorias/presencas')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('appointments.data.0.student', fn (Assert $student) => $student
                    ->has('id')->has('name')->where('role', Role::Student->value)
                    ->missing('email')->missing('password')->missing('remember_token')));
    }

    public function test_list_is_paginated_stably_and_does_not_replace_upcoming_list(): void
    {
        $ids = [];

        foreach (range(1, 16) as $number) {
            $ids[] = $this->book()->id;
        }
        $future = $this->book(['starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour()]);

        $this->actingAs($this->monitor)->get('/monitorias/presencas')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('appointments.data', 15)->where('appointments.total', 16)
                ->where('appointments.data.0.id', $ids[0])
                ->where('appointments.data.14.id', $ids[14]));
        $this->get('/monitorias/presencas?page=2')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('appointments.data', 1)->where('appointments.data.0.id', $ids[15]));
        $this->get(route('monitor.appointments.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('appointments.total', 1)->where('appointments.data.0.id', $future->id));
    }

    public function test_empty_list_and_access_restrictions_are_supported(): void
    {
        $this->get('/monitorias/presencas')->assertRedirect(route('login'));

        foreach ([Role::Student, Role::Professor, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/monitorias/presencas')->assertForbidden();
        }
        $this->actingAs($this->monitor)->get('/monitorias/presencas')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('appointments.total', 0));
    }

    /** @param array<string, mixed> $slotAttributes */
    private function book(array $slotAttributes = [], BookingStatus $status = BookingStatus::Confirmed): Booking
    {
        $slot = Slot::factory()->for($this->group)->for($this->monitor, 'monitor')->create([
            'starts_at' => now()->subHours(2),
            'ends_at'   => now()->subHour(),
            ...$slotAttributes,
        ]);

        return Booking::factory()->for($slot)->create(['status' => $status]);
    }
}
