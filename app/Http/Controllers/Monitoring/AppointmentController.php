<?php

namespace App\Http\Controllers\Monitoring;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\{Booking, Slot};
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\{Inertia, Response};

class AppointmentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewUpcoming', Booking::class);

        $monitorId    = $request->user()->id;
        $appointments = Booking::query()
            ->join('slots', 'bookings.slot_id', '=', 'slots.id')
            ->join('users as students', 'bookings.user_id', '=', 'students.id')
            ->where('bookings.status', BookingStatus::Confirmed)
            ->where('slots.monitor_id', $monitorId)
            ->whereNull('slots.cancelled_at')
            ->where('slots.starts_at', '>', now())
            ->whereExists(fn (Builder $query) => $query
                ->selectRaw('1')
                ->from('class_monitor')
                ->whereColumn('class_monitor.class_group_id', 'slots.class_group_id')
                ->where('class_monitor.user_id', $monitorId)
                ->whereNull('class_monitor.removed_at'))
            ->select(['bookings.id', 'bookings.slot_id', 'bookings.user_id', 'bookings.subject'])
            ->with([
                'student:id,name,role',
                'slot:id,class_group_id,starts_at,ends_at,location',
                'slot.classGroup:id,course_id,number',
                'slot.classGroup.course:id,code,name',
            ])
            ->orderBy('slots.starts_at')
            ->orderBy('students.name')
            ->orderBy('bookings.id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Booking $booking) => [
                'id'      => $booking->id,
                'subject' => $booking->subject,
                'student' => [
                    'id'   => $booking->student->id,
                    'name' => $booking->student->name,
                    'role' => $booking->student->role->value,
                ],
                'slot' => [
                    'starts_at'   => $booking->slot->starts_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                    'ends_at'     => $booking->slot->ends_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                    'location'    => $booking->slot->location,
                    'class_group' => $booking->slot->classGroup->number,
                    'course'      => $booking->slot->classGroup->course->only(['code', 'name']),
                ],
            ]);

        return Inertia::render('monitoring/appointments/index', ['appointments' => $appointments]);
    }
}
