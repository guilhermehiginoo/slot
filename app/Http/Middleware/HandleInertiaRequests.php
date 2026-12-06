<?php

namespace App\Http\Middleware;

use App\Models\{Booking, Message, MonitorReview, RoomReservation, Slot};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'canViewMonitorReviews' => fn () => $request->user()?->can('viewAny', MonitorReview::class) ?? false,
            'canManageSlots'        => fn () => $request->user()?->can('viewAny', Slot::class) ?? false,
            'canReserveRooms'       => fn () => $request->user()?->can('search', RoomReservation::class) ?? false,
            'canViewAppointments'   => fn () => $request->user()?->can('viewUpcoming', Booking::class) ?? false,
            'unreadMessages'        => fn () => $request->user() ? Message::query()
                ->unreadFor($request->user())
                ->whereHas('conversation', fn (Builder $query) => $query->forParticipant($request->user()))
                ->count() : 0,
            'currentSemester' => config('slot.current_semester'),
            'sidebarOpen'     => !$request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
