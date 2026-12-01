<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\{CancelBooking, CreateBooking};
use App\Http\Requests\Bookings\StoreBookingRequest;
use App\Models\{Booking, Slot};
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\Gate;
use Inertia\{Inertia, Response};

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Booking::class);

        $bookings = Booking::query()
            ->join('slots', 'bookings.slot_id', '=', 'slots.id')
            ->where('bookings.user_id', $request->user()->id)
            ->select(['bookings.id', 'bookings.slot_id', 'bookings.subject', 'bookings.status'])
            ->with([
                'slot:id,class_group_id,monitor_id,starts_at,ends_at,location,cancelled_at',
                'slot.monitor:id,name',
                'slot.classGroup:id,course_id,number',
                'slot.classGroup.course:id,code,name',
            ])
            ->orderBy('slots.starts_at')
            ->orderBy('bookings.id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Booking $booking) => [
                'id'      => $booking->id,
                'subject' => $booking->subject,
                'status'  => $booking->status->value,
                'slot'    => [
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
