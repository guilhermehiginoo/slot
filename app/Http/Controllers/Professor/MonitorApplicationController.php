<?php

namespace App\Http\Controllers\Professor;

use App\Actions\Monitoring\ReviewMonitorApplication;
use App\Enums\MonitorApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Professor\ReviewMonitorApplicationRequest;
use App\Models\MonitorApplication;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MonitorApplicationController extends Controller
{
    public function update(ReviewMonitorApplicationRequest $request, MonitorApplication $monitorApplication, ReviewMonitorApplication $reviewMonitorApplication): RedirectResponse
    {
        $status = $request->enum('status', MonitorApplicationStatus::class) ?? MonitorApplicationStatus::Rejected;

        $reviewMonitorApplication->handle($request->user(), $monitorApplication, $status, $request->validated('rejection_reason'));

        $message = $status === MonitorApplicationStatus::Approved ? 'Solicitação aprovada.' : 'Solicitação recusada.';
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
