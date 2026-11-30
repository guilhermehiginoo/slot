<?php

namespace App\Http\Controllers;

use App\Http\Requests\Courses\ShowCourseRequest;
use App\Models\{ClassGroup, Course, Slot, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Inertia\{Inertia, Response};

class CourseController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->value() ?: null;

        $courses = Course::query()
            ->active()
            ->search($search)
            ->select(['code', 'name'])
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('courses/index', [
            'courses' => $courses,
            'filters' => ['search' => $search],
        ]);
    }

    public function show(ShowCourseRequest $request, Course $course): Response
    {
        $people = fn (BelongsToMany $query) => $query->select(['users.id', 'users.name'])->orderBy('users.name');

        $classGroups = $course->classGroups()
            ->currentSemester()
            ->select(['id', 'course_id', 'number', 'schedule'])
            ->with(['professors' => $people, 'monitors' => $people])
            ->orderBy('number')
            ->get()
            ->map(fn (ClassGroup $classGroup) => [
                'id'         => $classGroup->id,
                'number'     => $classGroup->number,
                'schedule'   => $classGroup->schedule,
                'professors' => $classGroup->professors->map(fn (User $user) => $user->name)->all(),
                'monitors'   => $classGroup->monitors->map(fn (User $user) => $user->name)->all(),
            ]);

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
