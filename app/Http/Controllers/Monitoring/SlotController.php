<?php

namespace App\Http\Controllers\Monitoring;

use App\Actions\Monitoring\{CancelSlot, SaveSlot};
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitoring\SaveSlotRequest;
use App\Models\{ClassGroup, Room, RoomReservation, Slot};
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\Gate;
use Inertia\{Inertia, Response};

class SlotController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Slot::class);

        $monitor = $request->user();
        $groups  = $monitor->monitoredClassGroups()->with('course:id,code,name')
            ->orderBy('semester', 'desc')->orderBy('class_groups.id')->get();
        $slots = Slot::query()->where('monitor_id', $monitor->id)
            ->with([
                'classGroup.course:id,code,name',
                'room:id,building,name,is_active',
            ])
            ->withCount('activeBookings as booked_seats')
            ->orderByDesc('starts_at')
            ->paginate(20);
        $reservations = RoomReservation::query()
            ->active()
            ->where('user_id', $monitor->id)
            ->where('ends_at', '>', now()->utc())
            ->with('room:id,building,name')
            ->orderBy('starts_at')
            ->get(['id', 'room_id', 'starts_at', 'ends_at'])
            ->map(fn (RoomReservation $reservation) => [
                'id'        => $reservation->id,
                'room_id'   => $reservation->room_id,
                'room'      => "{$reservation->room->building} {$reservation->room->name}",
                'starts_at' => $reservation->starts_at->setTimezone(Slot::TIMEZONE)->format('Y-m-d\TH:i'),
                'ends_at'   => $reservation->ends_at->setTimezone(Slot::TIMEZONE)->format('Y-m-d\TH:i'),
            ]);

        return Inertia::render('monitoring/slots/index', [
            'groups' => $groups->map(fn (ClassGroup $group) => [
                'id'    => $group->id,
                'label' => "{$group->course->code} {$group->number} · {$group->semester}",
            ]),
            'slots' => $slots->through(fn (Slot $slot) => [
                'id'                  => $slot->id,
                'group'               => "{$slot->classGroup->course->code} {$slot->classGroup->number}",
                'group_id'            => $slot->class_group_id,
                'starts_at'           => $slot->starts_at->setTimezone(Slot::TIMEZONE)->format('Y-m-d\TH:i'),
                'ends_at'             => $slot->ends_at->setTimezone(Slot::TIMEZONE)->format('Y-m-d\TH:i'),
                'location'            => $slot->location,
                'room'                => $slot->room?->only(['id', 'building', 'name', 'is_active']),
                'room_reservation_id' => $slot->room_reservation_id,
                'capacity'            => $slot->capacity,
                'cancelled'           => $slot->cancelled_at !== null,
                'booked_seats'        => (int) $slot->booked_seats,
                'ended'               => $slot->ends_at->isPast(),
                'editable'            => $slot->cancelled_at === null
                    && $slot->starts_at->isFuture()
                    && (int) $slot->booked_seats === 0
                    && $groups->contains('id', $slot->class_group_id),
            ]),
            'reservations' => $reservations,
            'rooms'        => Room::query()->select(['id', 'building', 'name'])->where('is_active', true)->orderBy('building')->orderBy('name')->get(),
        ]);
    }

    public function store(SaveSlotRequest $request, ClassGroup $classGroup, SaveSlot $saveSlot): RedirectResponse
    {
        $count = $saveSlot->handle($request->user(), $classGroup, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => $count === 1 ? 'Horário publicado.' : "{$count} horários publicados."]);

        return to_route('monitor.slots.index');
    }

    public function update(SaveSlotRequest $request, Slot $slot, SaveSlot $saveSlot): RedirectResponse
    {
        $saveSlot->handle($request->user(), $slot->classGroup, $request->validated(), $slot);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Horário atualizado.']);

        return to_route('monitor.slots.index');
    }

    public function destroy(Slot $slot, CancelSlot $cancelSlot): RedirectResponse
    {
        Gate::authorize('delete', $slot);

        $cancelSlot->handle($slot);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Horário cancelado.']);

        return to_route('monitor.slots.index');
    }
}
