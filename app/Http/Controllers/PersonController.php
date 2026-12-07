<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\People\IndexPeopleRequest;
use App\Models\{ClassGroup, Conversation, Slot, User};
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\{Inertia, Response};

class PersonController extends Controller
{
    public function index(IndexPeopleRequest $request): Response
    {
        $people = User::query()
            ->listedInDirectory()
            ->searchName($request->search())
            ->when($request->role() === 'professor', fn ($query) => $query->teaching())
            ->when($request->role() === 'monitor', fn ($query) => $query->monitoring())
            ->select(['id', 'name', 'role'])
            ->with([
                'taughtClassGroups'    => self::offeredClassGroups(...),
                'monitoredClassGroups' => self::offeredClassGroups(...),
                'taughtClassGroups.course:id,code',
                'monitoredClassGroups.course:id,code',
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $person) => [
                'id'      => $person->id,
                'name'    => $person->name,
                'role'    => self::directoryRole($person),
                'courses' => self::directoryClassGroups($person)
                    ->map(fn (ClassGroup $classGroup) => $classGroup->course->code)
                    ->unique()
                    ->sort()
                    ->values()
                    ->all(),
            ]);

        return Inertia::render('people/index', [
            'people'  => $people,
            'filters' => ['search' => $request->search(), 'role' => $request->role()],
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        Gate::authorize('viewProfile', $user);

        $isProfessor = $user->role === Role::Professor;
        $relation    = $isProfessor ? $user->taughtClassGroups() : $user->monitoredClassGroups();

        $classGroups = $relation
            ->offered()
            ->select(['class_groups.id', 'class_groups.course_id', 'class_groups.number'])
            ->with('course:id,code,name')
            ->get()
            ->sortBy(fn (ClassGroup $classGroup) => "{$classGroup->course->code} {$classGroup->number}")
            ->values();

        $slots = $isProfessor ? null : Slot::query()
            ->active()
            ->upcoming()
            ->where('monitor_id', $user->id)
            ->whereIn('class_group_id', $classGroups->pluck('id'))
            ->select(['id', 'class_group_id', 'starts_at', 'ends_at', 'location', 'capacity'])
            ->with(['classGroup:id,course_id,number', 'classGroup.course:id,code'])
            ->withCount('activeBookings as booked_seats')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Slot $slot) => [
                'id'              => $slot->id,
                'monitor'         => $user->name,
                'class_group'     => "{$slot->classGroup->course->code} {$slot->classGroup->number}",
                'starts_at'       => $slot->starts_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                'ends_at'         => $slot->ends_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                'location'        => $slot->location,
                'capacity'        => $slot->capacity,
                'remaining_seats' => $slot->remainingSeats(),
            ]);

        return Inertia::render('people/show', [
            'person'      => ['id' => $user->id, 'name' => $user->name, 'role' => self::directoryRole($user)],
            'classGroups' => $classGroups->map(fn (ClassGroup $classGroup) => [
                'id'     => $classGroup->id,
                'number' => $classGroup->number,
                'course' => $classGroup->course->only(['code', 'name']),
            ]),
            'slots'      => $slots,
            'canBook'    => $request->user()->id !== $user->id,
            'canMessage' => $request->user()->can('create', [Conversation::class, $user]),
        ]);
    }

    /**
     * @param  BelongsToMany<ClassGroup, User>  $query
     */
    private static function offeredClassGroups(BelongsToMany $query): void
    {
        $query->offered()->select(['class_groups.id', 'class_groups.course_id']);
    }

    private static function directoryRole(User $person): string
    {
        return $person->role === Role::Professor ? 'professor' : 'monitor';
    }

    /**
     * @return Collection<int, ClassGroup>
     */
    private static function directoryClassGroups(User $person): Collection
    {
        return $person->role === Role::Professor ? $person->taughtClassGroups : $person->monitoredClassGroups;
    }
}
