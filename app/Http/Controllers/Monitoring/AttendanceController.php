<?php

namespace App\Http\Controllers\Monitoring;

use App\Actions\Monitoring\RecordAttendance;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitoring\RecordAttendanceRequest;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    public function update(RecordAttendanceRequest $request, Booking $booking, RecordAttendance $recordAttendance): RedirectResponse
    {
        Gate::authorize('recordAttendance', $booking);
        $status = BookingStatus::from((string) $request->validated('status'));
        $recordAttendance->handle($request->user(), $booking, $status);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Presença salva.']);

        return back();
    }
}
