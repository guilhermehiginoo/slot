<?php

namespace App\Http\Controllers\Monitoring;

use App\Actions\Monitoring\RecordAttendance;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitoring\RecordAttendanceRequest;
use App\Models\{Booking, Slot};
use Illuminate\Database\Query\Builder;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\Gate;
use Inertia\{Inertia, Response};

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewUpcoming', Booking::class);
        $monitorId    = $request->user()->id;
        $appointments = Booking::query()
            ->join('slots', 'slots.id', '=', 'bookings.slot_id')
            ->select(['bookings.id', 'bookings.slot_id', 'bookings.user_id', 'bookings.subject', 'bookings.status'])
            ->whereIn('bookings.status', [BookingStatus::Confirmed, BookingStatus::Attended, BookingStatus::NoShow])
            ->where('slots.monitor_id', $monitorId)
            ->whereNull('slots.cancelled_at')
            ->where('slots.ends_at', '<=', now())
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('class_monitor')
                ->whereColumn('class_monitor.class_group_id', 'slots.class_group_id')
                ->where('class_monitor.user_id', $monitorId)->whereNull('class_monitor.removed_at'))
            ->with([
                'student:id,name,role',
                'slot:id,class_group_id,starts_at,ends_at,location',
                'slot.classGroup:id,course_id,number',
                'slot.classGroup.course:id,code,name',
            ])
            ->orderByDesc('slots.ends_at')
            ->orderBy('bookings.id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Booking $booking) => [
                'id'      => $booking->id,
                'subject' => $booking->subject,
                'status'  => $booking->status->value,
                'student' => $booking->student->only(['id', 'name', 'role']),
                'slot'    => [
                    'starts_at'   => $booking->slot->starts_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                    'ends_at'     => $booking->slot->ends_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                    'location'    => $booking->slot->location,
                    'class_group' => $booking->slot->classGroup->number,
                    'course'      => $booking->slot->classGroup->course->only(['code', 'name']),
                ],
            ]);

        return Inertia::render('monitoring/attendance/index', ['appointments' => $appointments]);
    }

    public function update(RecordAttendanceRequest $request, Booking $booking, RecordAttendance $recordAttendance): RedirectResponse
    {
        Gate::authorize('recordAttendance', $booking);
        $status = BookingStatus::from((string) $request->validated('status'));
        $recordAttendance->handle($request->user(), $booking, $status);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Presença salva.']);

        return back();
    }
}
