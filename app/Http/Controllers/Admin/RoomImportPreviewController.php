<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ImportRooms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreviewRoomImportRequest;
use App\Support\RoomCsvParser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RoomImportPreviewController extends Controller
{
    public function store(PreviewRoomImportRequest $request, RoomCsvParser $parser, ImportRooms $importRooms): RedirectResponse
    {
        $result             = $parser->parse($request->file('csv'));
        $summary            = $importRooms->preview($result['valid']);
        $summary['valid']   = count($result['valid']);
        $summary['invalid'] = count($result['errors']);
        $summary['errors']  = $result['errors'];
        $summary['preview'] = true;

        Inertia::flash('roomImport', $summary);

        return to_route('admin.rooms.index');
    }
}
