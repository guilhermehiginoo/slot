<?php

namespace App\Http\Controllers\Monitoring;

use App\Actions\Monitoring\CreateMonitorReview;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitoring\StoreMonitorReviewRequest;
use App\Models\{Booking, ClassMonitor, MonitorReview};
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\Gate;
use Inertia\{Inertia, Response};

class MonitorReviewController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', MonitorReview::class);

        $months      = MonitorReview::recentMonths();
        $memberships = ClassMonitor::query()->active()
            ->where('user_id', $request->user()->id)
            ->with('classGroup.course:id,code,name')
            ->withReviewStats($months)
            ->orderByDesc('appointed_at')
            ->orderBy('id')
            ->get();

        $comments = MonitorReview::query()->whereBetween('month', $months)
            ->whereIn('class_monitor_id', $memberships->where('reviews_count', '>=', 3)->modelKeys())
            ->whereNotNull('comment')
            ->inRandomOrder()
            ->get(['class_monitor_id', 'comment'])
            ->groupBy('class_monitor_id');

        return Inertia::render('monitoring/reviews/index', [
            'summaries' => $memberships->map(fn (ClassMonitor $membership) => [
                'id'       => $membership->class_group_id,
                'course'   => $membership->classGroup->course->only(['name', 'code']),
                'number'   => $membership->classGroup->number,
                'semester' => $membership->classGroup->semester,
                'average'  => $membership->reviewSummary()['average'] ?? null,
                'comments' => $comments->get($membership->id)?->pluck('comment')->all() ?? [],
            ]),
        ]);
    }

    public function store(StoreMonitorReviewRequest $request, Booking $booking, CreateMonitorReview $createMonitorReview): RedirectResponse
    {
        $validated = $request->validated();
        $comment   = $validated['comment'] ?? null;

        $createMonitorReview->handle(
            $request->user(),
            $booking,
            (int) $validated['rating'],
            is_string($comment) ? $comment : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Avaliação enviada']);

        return back();
    }
}
