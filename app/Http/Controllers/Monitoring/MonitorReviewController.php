<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Models\{ClassMonitor, MonitorReview};
use Illuminate\Http\Request;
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
}
