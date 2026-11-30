<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CreateBooking;
use App\Http\Requests\Bookings\StoreBookingRequest;
use App\Models\Slot;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class BookingController extends Controller
{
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
}
