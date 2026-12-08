<?php

namespace App\Http\Controllers;

use App\Enums\{CourseFilter, MonitorApplicationStatus, Role};
use App\Http\Requests\Courses\{IndexCoursesRequest, ShowCourseRequest};
use App\Models\{ClassGroup, Course, Slot, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\{BelongsToMany, HasMany};
use Inertia\{Inertia, Response};

class CourseController extends Controller
{
    public function index(IndexCoursesRequest $request): Response
    {
        $search = $request->search();
        $filter = $request->filter();

        $courses = Course::query()
            ->active()
            ->search($search)
            ->when($filter === CourseFilter::WithMonitors, fn (Builder $query) => $query->withMonitors())
            ->when($filter === CourseFilter::WithSlots, fn (Builder $query) => $query->withOpenSlots())
            ->select(['id', 'code', 'name'])
            ->withOfferCounts()
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Course $course) => [
                'code'             => $course->code,
                'name'             => $course->name,
                'monitors_count'   => $course->monitors_count,
                'open_slots_count' => $course->open_slots_count,
            ]);

        return Inertia::render('courses/index', [
            'courses' => $courses,
            'filters' => ['search' => $search, 'filter' => $filter->value],
        ]);
    }

    public function show(ShowCourseRequest $request, Course $course): Response
    {
        $viewer = $request->user();
        $people = fn (BelongsToMany $query) => $query->select(['users.id', 'users.name'])->orderBy('users.name');

        $classGroups = $course->classGroups()
            ->currentSemester()
            ->select(['id', 'course_id', 'number', 'schedule'])
            ->with([
                'professors'          => $people,
                'monitors'            => $people,
                'monitorApplications' => fn (HasMany $query) => $query
                    ->select(['id', 'class_group_id', 'status', 'rejection_reason', 'created_at'])
                    ->where('user_id', $viewer->id)
                    ->latest()
                    ->latest('id'),
            ])
            ->orderBy('number')
            ->get()
            ->map(function (ClassGroup $classGroup) use ($viewer) {
                $application = $classGroup->monitorApplications->first();
                $isMonitor   = $classGroup->monitors->contains('id', $viewer->id);

                return [
                    'id'          => $classGroup->id,
                    'number'      => $classGroup->number,
                    'schedule'    => $classGroup->schedule,
                    'professors'  => $classGroup->professors->map(fn (User $user) => $user->name)->all(),
                    'monitors'    => $classGroup->monitors->map(fn (User $user) => $user->name)->all(),
                    'is_monitor'  => $isMonitor,
                    'application' => $application?->only(['status', 'rejection_reason']),
                    'can_apply'   => $viewer->role === Role::Student
                        && !$isMonitor
                        && $application?->status !== MonitorApplicationStatus::Pending,
                ];
            });

        $pastProfessors = User::query()
            ->whereHas('taughtClassGroups', fn (Builder $query) => $query
                ->where('course_id', $course->id)
                ->where('semester', '<', config('slot.current_semester')))
            ->orderBy('name')
            ->pluck('name');

        $slots = Slot::query()
            ->active()
            ->upcoming()
            ->ofCurrentSemester($course)
            ->startingBetween($request->periodStart(), $request->periodEnd())
            ->select(['id', 'class_group_id', 'monitor_id', 'starts_at', 'ends_at', 'location', 'capacity'])
            ->with(['monitor:id,name', 'classGroup:id,number'])
            ->withCount('activeBookings as booked_seats')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Slot $slot) => [
                'id'              => $slot->id,
                'monitor'         => $slot->monitor->name,
                'class_group'     => $slot->classGroup->number,
                'starts_at'       => $slot->starts_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                'ends_at'         => $slot->ends_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                'location'        => $slot->location,
                'capacity'        => $slot->capacity,
                'remaining_seats' => $slot->remainingSeats(),
            ]);

        return Inertia::render('courses/show', [
            'course'         => $course->only(['code', 'name', 'description', 'workload_hours']),
            'classGroups'    => $classGroups,
            'pastProfessors' => $pastProfessors,
            'slots'          => $slots,
            'filters'        => $request->filters(),
        ]);
    }
}
