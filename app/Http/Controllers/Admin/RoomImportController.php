<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ImportRooms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfirmRoomImportRequest;
use App\Support\RoomCsvParser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RoomImportController extends Controller
{
    public function store(ConfirmRoomImportRequest $request, RoomCsvParser $parser, ImportRooms $importRooms): RedirectResponse
    {
        $result             = $parser->parse($request->file('csv'));
        $summary            = $importRooms->handle($result['valid']);
        $summary['invalid'] = count($result['errors']);
        $summary['errors']  = $result['errors'];
        $summary['preview'] = false;

        Inertia::flash('toast', [
            'type'    => 'success',
            'message' => "Importação concluída: {$summary['created']} criadas, {$summary['updated']} atualizadas, {$summary['ignored']} sem alteração, {$summary['invalid']} inválidas.",
        ]);
        Inertia::flash('roomImport', $summary);

        return to_route('admin.rooms.index');
    }
}
