<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\{CreateRoom, SetRoomActive, UpdateRoom};
use App\Actions\Admin\ImportRooms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\{ImportRoomsRequest, SaveRoomRequest};
use App\Models\Room;
use App\Support\RoomCsvParser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\Gate;
use Inertia\{Inertia, Response};

class RoomController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Room::class);

        $building = $request->string('building')->trim()->value() ?: null;
        $type     = $request->string('type')->trim()->value() ?: null;

        $rooms = Room::query()
            ->select(['id', 'building', 'floor', 'name', 'type', 'capacity', 'is_active'])
            ->when($building, fn (Builder $query, string $building) => $query->where('building', $building))
            ->when($type, fn (Builder $query, string $type) => $query->where('type', $type))
            ->orderBy('building')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/rooms/index', [
            'rooms'     => $rooms,
            'filters'   => ['building' => $building, 'type' => $type],
            'buildings' => Room::query()->distinct()->orderBy('building')->pluck('building')->values(),
        ]);
    }

    public function store(SaveRoomRequest $request, CreateRoom $createRoom): RedirectResponse
    {
        $createRoom->handle($request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sala salva com sucesso!']);

        return to_route('admin.rooms.index');
    }

    public function update(SaveRoomRequest $request, Room $room, UpdateRoom $updateRoom): RedirectResponse
    {
        $updateRoom->handle($room, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sala salva com sucesso!']);

        return to_route('admin.rooms.index');
    }

    public function deactivate(Room $room, SetRoomActive $setRoomActive): RedirectResponse
    {
        Gate::authorize('deactivate', $room);
        $setRoomActive->handle($room, false);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sala desativada com sucesso!']);

        return to_route('admin.rooms.index');
    }

    public function activate(Room $room, SetRoomActive $setRoomActive): RedirectResponse
    {
        Gate::authorize('activate', $room);
        $setRoomActive->handle($room, true);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sala reativada com sucesso!']);

        return to_route('admin.rooms.index');
    }

    public function importPreview(ImportRoomsRequest $request, RoomCsvParser $parser): RedirectResponse
    {
        $result = $parser->parse($request->file('csv'));
        Inertia::flash('roomImport', [
            'valid'  => count($result['valid']),
            'errors' => $result['errors'],
        ]);

        return to_route('admin.rooms.index');
    }

    public function importConfirm(ImportRoomsRequest $request, RoomCsvParser $parser, ImportRooms $importRooms): RedirectResponse
    {
        $result             = $parser->parse($request->file('csv'));
        $summary            = $importRooms->handle($result['valid']);
        $summary['invalid'] = count($result['errors']);
        $summary['errors']  = $result['errors'];

        Inertia::flash('toast', ['type' => 'success', 'message' => "Importação concluída: {$summary['created']} criadas, {$summary['updated']} atualizadas, {$summary['invalid']} ignoradas."]);
        Inertia::flash('roomImport', $summary);

        return to_route('admin.rooms.index');
    }
}
