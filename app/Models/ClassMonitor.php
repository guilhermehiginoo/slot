<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, Pivot};

/**
 * @property int $id
 * @property int $reviews_count
 * @property int $attendance_count
 * @property numeric-string|float|null $reviews_avg_rating
 * @property int $class_group_id
 * @property int $user_id
 * @property int $appointed_by
 * @property CarbonImmutable $appointed_at
 */
class ClassMonitor extends Pivot
{
    protected $table = 'class_monitor';

    public $incrementing = true;

    public $timestamps = false;

    /** @return BelongsTo<ClassGroup, $this> */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    /** @return HasMany<MonitorReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(MonitorReview::class, 'class_monitor_id');
    }

    /** @param Builder<ClassMonitor> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('removed_at');
    }

    /** @param Builder<ClassMonitor> $query */
    #[Scope]
    protected function currentSemester(Builder $query): void
    {
        $query->whereIn('class_group_id', ClassGroup::query()->currentSemester()->select('id'));
    }

    /** @param Builder<ClassMonitor> $query */
    #[Scope]
    protected function reviewableFor(Builder $query, int $monitorId): void
    {
        $query->active()->currentSemester()->where('user_id', $monitorId);
    }

    /**
     * @param Builder<ClassMonitor> $query
     * @param array{string, string}|null $months
     */
    #[Scope]
    protected function withReviewStats(Builder $query, ?array $months = null): void
    {
        $months ??= MonitorReview::recentMonths();
        $recent = fn (Builder $reviews) => $reviews->whereBetween('month', $months);
        $query->withCount(['reviews' => $recent])->withAvg(['reviews' => $recent], 'rating');
    }

    /** @param Builder<ClassMonitor> $query */
    #[Scope]
    protected function withAttendanceCount(Builder $query): void
    {
        $query->addSelect(['attendance_count' => Booking::query()
            ->selectRaw('count(*)')
            ->join('slots', 'slots.id', '=', 'bookings.slot_id')
            ->whereColumn('slots.monitor_id', 'class_monitor.user_id')
            ->whereColumn('slots.class_group_id', 'class_monitor.class_group_id')
            ->where('bookings.status', BookingStatus::Attended)
            ->whereNull('slots.cancelled_at')
            ->where('slots.ends_at', '<=', now()),
        ]);
    }

    /** @return array{average: float, count: int}|null */
    public function reviewSummary(): ?array
    {
        if ($this->reviews_count < 3) {
            return null;
        }

        return [
            'average' => round((float) $this->reviews_avg_rating, 1),
            'count'   => $this->reviews_count,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appointed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
