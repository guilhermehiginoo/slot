<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\{Fillable, Scope};
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\{HasMany, HasManyThrough};
use Illuminate\Support\{Carbon, Str};
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property int|null $workload_hours
 * @property string $search_name
 * @property int $monitors_count
 * @property int $open_slots_count
 * @property CarbonImmutable|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'name', 'description', 'workload_hours'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    public static function normalize(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at'    => 'datetime',
            'workload_hours' => 'integer',
        ];
    }

    /**
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::set(fn (string $value) => [
            'name'        => $value,
            'search_name' => self::normalize($value),
        ]);
    }

    /**
     * @return HasMany<ClassGroup, $this>
     */
    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }

    /**
     * @return HasManyThrough<ClassMonitor, ClassGroup, $this>
     */
    public function monitorships(): HasManyThrough
    {
        return $this->hasManyThrough(ClassMonitor::class, ClassGroup::class);
    }

    /**
     * @return HasManyThrough<Slot, ClassGroup, $this>
     */
    public function slots(): HasManyThrough
    {
        return $this->hasManyThrough(Slot::class, ClassGroup::class);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        if ($term === null) {
            return;
        }

        $normalized = self::normalize($term);

        $query->where(fn (Builder $query) => $query
            ->whereLike('code', Str::upper($normalized) . '%')
            ->orWhereLike('search_name', "%{$normalized}%"));
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function withMonitors(Builder $query): void
    {
        $query->whereHas('monitorships', fn (Builder $monitorships) => $this->currentMonitorships($monitorships));
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function withOpenSlots(Builder $query): void
    {
        $query->whereHas('slots', fn (Builder $slots) => $this->currentOpenSlots($slots));
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function withOfferCounts(Builder $query): void
    {
        $query->withCount([
            'monitorships as monitors_count' => fn (Builder $monitorships) => $this->currentMonitorships($monitorships)
                ->select(DB::raw('count(distinct class_monitor.user_id)')),
            'slots as open_slots_count' => fn (Builder $slots) => $this->currentOpenSlots($slots),
        ]);
    }

    /**
     * @param  Builder<ClassMonitor>  $monitorships
     * @return Builder<ClassMonitor>
     */
    private function currentMonitorships(Builder $monitorships): Builder
    {
        return $monitorships->whereNull('class_monitor.removed_at')
            ->where('class_groups.semester', config('slot.current_semester'));
    }

    /**
     * @param  Builder<Slot>  $slots
     * @return Builder<Slot>
     */
    private function currentOpenSlots(Builder $slots): Builder
    {
        return $slots->whereNull('slots.cancelled_at')
            ->where('slots.starts_at', '>', now())
            ->where('class_groups.semester', config('slot.current_semester'));
    }
}
