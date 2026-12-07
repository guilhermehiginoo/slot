<?php

namespace App\Http\Controllers;

use App\Enums\{BookingStatus, MonitorApplicationStatus, Role};
use App\Models\{Booking, ClassGroup, Course, MonitorInvitation, Room, Slot, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\{Inertia, Response};

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $viewer             = $request->user();
        $monitorInvitations = $viewer->monitorInvitations()
            ->pending()
            ->select(['id', 'class_group_id', 'invited_by', 'created_at'])
            ->with(['classGroup:id,course_id,number', 'classGroup.course:id,code,name', 'invitedBy:id,name'])
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (MonitorInvitation $invitation) => [
                'id'         => $invitation->id,
                'classGroup' => [
                    'number' => $invitation->classGroup->number,
                    'course' => $invitation->classGroup->course->only(['code', 'name']),
                ],
                'invitedBy'  => $invitation->invitedBy->name,
                'created_at' => $invitation->created_at?->toIso8601String(),
            ]);

        return Inertia::render('dashboard', [
            'monitorInvitations' => $monitorInvitations,
            'upcomingBookings'   => $viewer->role === Role::Student
                ? $this->summarizeBookings($this->upcomingBookings()->where('bookings.user_id', $viewer->id))
                : null,
            'upcomingAppointments' => $viewer->can('viewUpcoming', Booking::class)
                ? $this->summarizeBookings($this->upcomingBookings()
                    ->where('slots.monitor_id', $viewer->id)
                    ->whereIn('slots.class_group_id', $viewer->monitoredClassGroups()->select('class_groups.id')))
                : null,
            'taughtClasses' => $viewer->role === Role::Professor ? $this->taughtClasses($viewer) : null,
            'adminTotals'   => $viewer->role === Role::Admin ? [
                'users'   => User::query()->count(),
                'courses' => Course::query()->count(),
                'classes' => ClassGroup::query()->count(),
                'rooms'   => Room::query()->count(),
            ] : null,
        ]);
    }

    /** @return Builder<Booking> */
    private function upcomingBookings(): Builder
    {
        return Booking::query()
            ->join('slots', 'bookings.slot_id', '=', 'slots.id')
            ->where('bookings.status', BookingStatus::Confirmed)
            ->whereNull('slots.cancelled_at')
            ->where('slots.starts_at', '>', now())
            ->select(['bookings.id', 'bookings.slot_id'])
            ->with(['slot:id,class_group_id,starts_at,ends_at', 'slot.classGroup:id,course_id,number', 'slot.classGroup.course:id,code,name'])
            ->orderBy('slots.starts_at')
            ->orderBy('bookings.id')
            ->limit(5);
    }

    /**
     * @param Builder<Booking> $query
     * @return list<array{id: int, classGroupId: int, course: string, classGroup: string, startsAt: string, endsAt: string}>
     */
    private function summarizeBookings(Builder $query): array
    {
        return array_values($query->get()->map(fn (Booking $booking) => [
            'id'           => $booking->id,
            'classGroupId' => $booking->slot->classGroup->id,
            'course'       => $booking->slot->classGroup->course->code,
            'classGroup'   => $booking->slot->classGroup->number,
            'startsAt'     => $booking->slot->starts_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
            'endsAt'       => $booking->slot->ends_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
        ])->all());
    }

    /** @return list<array{id: int, number: string, course: string, pending: int}> */
    private function taughtClasses(User $professor): array
    {
        return array_values(ClassGroup::query()
            ->select(['id', 'course_id', 'number'])
            ->currentSemester()
            ->taughtBy($professor)
            ->with('course:id,code')
            ->withCount(['monitorApplications' => fn (Builder $query) => $query->where('status', MonitorApplicationStatus::Pending)])
            ->orderBy(Course::select('code')->whereColumn('courses.id', 'class_groups.course_id'))
            ->orderBy('number')
            ->orderBy('id')
            ->limit(5)
            ->get()
            ->map(fn (ClassGroup $classGroup) => [
                'id'      => $classGroup->id,
                'number'  => $classGroup->number,
                'course'  => $classGroup->course->code,
                'pending' => $classGroup->monitor_applications_count,
            ])->all());
    }
}
