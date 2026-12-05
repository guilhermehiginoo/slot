<?php

namespace App\Http\Controllers;

use App\Http\Requests\Rooms\ShowRoomRequest;
use App\Models\{Room, RoomReservation};
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Inertia\{Inertia, Response};

class RoomController extends Controller
{
    public function show(ShowRoomRequest $request, Room $room): Response
    {
        $weekStart = CarbonImmutable::parse(
            $request->validated('week') ?? now('America/Fortaleza')->format('Y-m-d'),
            'America/Fortaleza',
        )->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $weekEnd = $weekStart->addWeek();

        $reservations = RoomReservation::query()
            ->select(['id', 'room_id', 'user_id', 'starts_at', 'ends_at', 'purpose'])
            ->active()
            ->where('room_id', $room->id)
            ->where('starts_at', '<', $weekEnd->utc())
            ->where('ends_at', '>', $weekStart->utc())
            ->with('user:id,name')
            ->withExists(['slots as has_active_slot' => fn (Builder $slots) => $slots->whereNull('cancelled_at')])
            ->orderBy('starts_at')
            ->get()
            ->map(fn (RoomReservation $reservation) => [
                'id'              => $reservation->id,
                'starts_at'       => $reservation->starts_at->setTimezone('America/Fortaleza')->format('Y-m-d\TH:i'),
                'ends_at'         => $reservation->ends_at->setTimezone('America/Fortaleza')->format('Y-m-d\TH:i'),
                'purpose'         => $reservation->purpose,
                'responsible'     => $reservation->user->name,
                'is_owner'        => $reservation->user_id === $request->user()->id,
                'has_active_slot' => $reservation->has_active_slot,
                'can_cancel'      => $reservation->user_id === $request->user()->id && !$reservation->has_active_slot,
            ]);

        return Inertia::render('rooms/show', [
            'room' => $room->only(['id', 'building', 'name', 'floor', 'type', 'capacity', 'is_active']),
            'week' => [
                'start'    => $weekStart->format('Y-m-d'),
                'previous' => $weekStart->subWeek()->format('Y-m-d'),
                'next'     => $weekStart->addWeek()->format('Y-m-d'),
            ],
            'reservations' => $reservations,
        ]);
    }
}
