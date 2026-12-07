<?php

namespace Tests\Feature\Monitoring;

use App\Models\{Booking, ClassGroup, Slot, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EndedSlotsListTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_slot_list_marks_ended_slots_and_does_not_offer_editing_them(): void
    {
        $this->travelTo('2026-12-07 18:00:00');
        $monitor = User::factory()->create();
        $group   = ClassGroup::factory()->create();
        $group->monitors()->attach($monitor, ['appointed_by' => $monitor->id, 'appointed_at' => now()->subMonth()]);
        $upcoming = Slot::factory()->for($group)->for($monitor, 'monitor')->create(['starts_at' => '2026-12-08 17:00:00', 'ends_at' => '2026-12-08 19:00:00']);
        $ended    = Slot::factory()->for($group)->for($monitor, 'monitor')->create(['starts_at' => '2026-12-07 15:00:00', 'ends_at' => '2026-12-07 17:00:00']);
        Booking::factory()->cancelled()->for($ended)->create();

        $this->actingAs($monitor)
            ->get(route('monitor.slots.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('slots.data.0.id', $upcoming->id)
                ->where('slots.data.0.ended', false)
                ->where('slots.data.0.editable', true)
                ->where('slots.data.1.id', $ended->id)
                ->where('slots.data.1.ended', true)
                ->where('slots.data.1.editable', false));
    }
}
