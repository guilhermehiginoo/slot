<?php

namespace App\Http\Controllers;

use App\Actions\Monitoring\ApplyForMonitoring;
use App\Http\Requests\Monitoring\ApplyForMonitoringRequest;
use App\Models\ClassGroup;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MonitorApplicationController extends Controller
{
    public function store(ApplyForMonitoringRequest $request, ClassGroup $classGroup, ApplyForMonitoring $applyForMonitoring): RedirectResponse
    {
        $applyForMonitoring->handle($request->user(), $classGroup, $request->validated('message'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Solicitação enviada.']);

        return back();
    }
}
