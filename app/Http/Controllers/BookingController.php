<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\{CancelBooking, CreateBooking};
use App\Enums\BookingStatus;
use App\Http\Requests\Bookings\StoreBookingRequest;
use App\Models\{Booking, Slot};
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\{DB, Gate};
use Inertia\{Inertia, Response};

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Booking::class);

        $now           = CarbonImmutable::now(Slot::TIMEZONE);
        $monthStartUtc = $now->startOfMonth()->utc();
        $nowUtc        = $now->utc();

        $bookings = Booking::query()
            ->join('slots', 'bookings.slot_id', '=', 'slots.id')
            ->leftJoin('class_monitor', fn (JoinClause $join) => $join
                ->on('class_monitor.class_group_id', '=', 'slots.class_group_id')
                ->on('class_monitor.user_id', '=', 'slots.monitor_id'))
            ->where('bookings.user_id', $request->user()->id)
            ->select([
                'bookings.id',
                'bookings.slot_id',
                'bookings.subject',
                'bookings.status',
                'class_monitor.id as class_monitor_id',
            ])
            ->with([
                'slot:id,class_group_id,monitor_id,starts_at,ends_at,location,cancelled_at',
                'slot.monitor:id,name',
                'slot.classGroup:id,course_id,number',
                'slot.classGroup.course:id,code,name',
            ])
            ->orderBy('slots.starts_at')
            ->orderBy('bookings.id')
            ->paginate(15)
            ->withQueryString();

        $reviewedClassMonitorIds = DB::table('monitor_review_receipts')
            ->where('user_id', $request->user()->id)
            ->where('month', $now->format('Y-m'))
            ->whereIn('class_monitor_id', $bookings->getCollection()->pluck('class_monitor_id')->filter())
            ->pluck('class_monitor_id')
            ->all();

        $bookings->through(fn (Booking $booking) => [
            'id'         => $booking->id,
            'subject'    => $booking->subject,
            'status'     => $booking->status->value,
            'can_review' => !in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::NoShow], true)
                && $booking->slot->cancelled_at === null
                && $booking->class_monitor_id !== null
                && $booking->slot->ends_at->greaterThanOrEqualTo($monthStartUtc)
                && $booking->slot->ends_at->lessThanOrEqualTo($nowUtc)
                && !in_array((int) $booking->class_monitor_id, $reviewedClassMonitorIds, true),
            'slot' => [
                'id'          => $booking->slot->id,
                'starts_at'   => $booking->slot->starts_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                'ends_at'     => $booking->slot->ends_at->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                'location'    => $booking->slot->location,
                'cancelled'   => $booking->slot->cancelled_at !== null,
                'monitor'     => $booking->slot->monitor->name,
                'class_group' => $booking->slot->classGroup->number,
                'course'      => $booking->slot->classGroup->course->only(['code', 'name']),
            ],
        ]);

        return Inertia::render('bookings/index', [
            'bookings' => $bookings,
        ]);
    }

    public function store(StoreBookingRequest $request, Slot $slot, CreateBooking $createBooking): RedirectResponse
    {
        $subject = $request->validated('subject');

        $createBooking->handle(
            $request->user(),
            $slot,
            is_string($subject) ? $subject : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Horário agendado.']);

        return back();
    }

    public function destroy(Booking $booking, CancelBooking $cancelBooking): RedirectResponse
    {
        Gate::authorize('delete', $booking);

        $cancelBooking->handle($booking);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Agendamento cancelado.']);

        return back();
    }
}
