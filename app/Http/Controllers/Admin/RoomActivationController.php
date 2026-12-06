<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SetRoomActive;
use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class RoomActivationController extends Controller
{
    public function store(Room $room, SetRoomActive $setRoomActive): RedirectResponse
    {
        Gate::authorize('activate', $room);

        $setRoomActive->handle($room, true);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sala reativada com sucesso!']);

        return to_route('admin.rooms.index');
    }

    public function destroy(Room $room, SetRoomActive $setRoomActive): RedirectResponse
    {
        Gate::authorize('deactivate', $room);

        $setRoomActive->handle($room, false);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sala desativada com sucesso!']);

        return to_route('admin.rooms.index');
    }
}
