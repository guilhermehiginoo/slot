<?php

namespace Tests\Feature;

use App\Models\{Booking, ClassGroup, Conversation, Course, Message, MonitorApplication, Room, Slot, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_pages_share_the_current_semester_for_the_sidebar(): void
    {
        config(['slot.current_semester' => '2027.1']);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('currentSemester', '2027.1'));
    }

    public function test_student_sees_only_own_upcoming_bookings_and_own_monitor_appointments(): void
    {
        $student   = User::factory()->create();
        $professor = User::factory()->professor()->create();
        $group     = ClassGroup::factory()->create();
        $group->monitors()->attach($student, ['appointed_by' => $professor->id, 'appointed_at' => now()]);

        $own = Booking::factory()->for($student, 'student')->create();
        Booking::factory()->cancelled()->for($student, 'student')->create();
        $past = Slot::factory()->create(['starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHour()]);
        Booking::factory()->for($student, 'student')->for($past)->create();
        $monitored   = Slot::factory()->for($group)->for($student, 'monitor')->create();
        $appointment = Booking::factory()->for($monitored)->create();
        $unlinked    = Slot::factory()->for($student, 'monitor')->create();
        Booking::factory()->for($unlinked)->create();

        $conversation = Conversation::factory()->between($student, $professor)->create();
        Message::factory()->for($conversation)->for($professor, 'sender')->create();
        Message::factory()->for($conversation)->for($student, 'sender')->create();

        $this->actingAs($student)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('unreadMessages', 1)
            ->has('upcomingBookings', 1)
            ->where('upcomingBookings.0.id', $own->id)
            ->has('upcomingAppointments', 1)
            ->where('upcomingAppointments.0.classGroupId', $group->id)
            ->where('upcomingAppointments.0.id', $appointment->id)
            ->where('taughtClasses', null)
            ->where('adminTotals', null));
    }

    public function test_professor_sees_pending_requests_only_for_own_classes(): void
    {
        $professor = User::factory()->professor()->create();
        $class     = ClassGroup::factory()->create(['semester' => config('slot.current_semester')]);
        $class->professors()->attach($professor->id);
        MonitorApplication::factory()->for($class)->create();
        MonitorApplication::factory()->approved()->for($class)->create();
        MonitorApplication::factory()->create();

        $this->actingAs($professor)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->has('taughtClasses', 1)
            ->where('taughtClasses.0.id', $class->id)
            ->where('taughtClasses.0.pending', 1)
            ->where('upcomingBookings', null)
            ->where('adminTotals', null));
    }

    public function test_admin_sees_totals(): void
    {
        $admin  = User::factory()->admin()->create();
        $course = Course::factory()->create();
        ClassGroup::factory()->for($course)->create();
        Room::factory()->create();
        Room::factory()->create(['is_active' => false]);

        $this->actingAs($admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('adminTotals', ['users' => 1, 'courses' => 1, 'classes' => 1, 'rooms' => 2])
            ->where('upcomingBookings', null)
            ->where('taughtClasses', null));
    }
}
