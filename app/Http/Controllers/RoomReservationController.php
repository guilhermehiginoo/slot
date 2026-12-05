<?php

namespace App\Http\Controllers;

use App\Actions\RoomReservations\{CancelRoomReservation, CreateRoomReservation};
use App\Http\Requests\RoomReservations\{CreateRoomReservationRequest, SearchAvailableRoomsRequest};
use App\Models\{Room, RoomReservation};
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\{Inertia, Response};

class RoomReservationController extends Controller
{
    public function index(SearchAvailableRoomsRequest $request): Response
    {
        $filters   = $request->validated();
        $hasPeriod = isset($filters['starts_at'], $filters['ends_at'], $filters['capacity']);
        $startsAt  = $hasPeriod
            ? CarbonImmutable::parse($filters['starts_at'], 'America/Fortaleza')
            : null;
        $endsAt = $hasPeriod
            ? CarbonImmutable::parse($filters['ends_at'], 'America/Fortaleza')
            : null;

        if ($startsAt !== null && $startsAt->lessThanOrEqualTo(now('America/Fortaleza'))) {
            throw ValidationException::withMessages([
                'starts_at' => 'O horário precisa começar no futuro',
            ]);
        }

        $query = Room::query()
            ->select(['id', 'building', 'floor', 'name', 'type', 'capacity', 'is_active'])
            ->where('is_active', true)
            ->when($filters['building'] ?? null, fn (Builder $query, string $building) => $query->where('building', $building))
            ->when($hasPeriod, function (Builder $query) use ($filters, $startsAt, $endsAt): void {
                $query
                    ->where('capacity', '>=', (int) $filters['capacity'])
                    ->whereDoesntHave('reservations', fn (Builder $reservations) => $reservations
                        ->active()
                        ->where('starts_at', '<', $endsAt?->utc())
                        ->where('ends_at', '>', $startsAt?->utc()));
            });

        if (!$hasPeriod) {
            $query->whereRaw('1 = 0');
        }

        $rooms = $query
            ->orderBy('building')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('room-reservations/index', [
            'rooms'     => $rooms,
            'buildings' => Room::query()
                ->where('is_active', true)
                ->distinct()
                ->orderBy('building')
                ->pluck('building')
                ->values(),
            'filters' => [
                'starts_at' => $filters['starts_at'] ?? null,
                'ends_at'   => $filters['ends_at'] ?? null,
                'capacity'  => isset($filters['capacity']) ? (int) $filters['capacity'] : null,
                'building'  => $filters['building'] ?? null,
            ],
        ]);
    }

    public function store(CreateRoomReservationRequest $request, CreateRoomReservation $createRoomReservation): RedirectResponse
    {
        $reservation = $createRoomReservation->handle($request->user(), $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sala reservada com sucesso.']);

        return to_route('rooms.show', [
            'room' => $reservation->room_id,
            'week' => $reservation->starts_at->setTimezone('America/Fortaleza')->startOfWeek()->format('Y-m-d'),
        ]);
    }

    public function destroy(RoomReservation $roomReservation, CancelRoomReservation $cancelRoomReservation): RedirectResponse
    {
        Gate::authorize('cancel', $roomReservation);
        $cancelRoomReservation->handle($roomReservation);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Reserva cancelada.']);

        return to_route('rooms.show', [
            'room' => $roomReservation->room_id,
            'week' => $roomReservation->starts_at->setTimezone('America/Fortaleza')->startOfWeek()->format('Y-m-d'),
        ]);
    }
}
