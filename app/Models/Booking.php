<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\{Fillable, Scope};
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $class_monitor_id
 * @property int $slot_id
 * @property int $user_id
 * @property string|null $subject
 * @property BookingStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['slot_id', 'user_id', 'subject', 'status'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => BookingStatus::Confirmed->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
        ];
    }

    /** @return BelongsTo<Slot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(Slot::class);
    }

    /** @return BelongsTo<User, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @param Builder<Booking> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', '!=', BookingStatus::Cancelled);
    }

    /** @param Builder<Booking> $query */
    #[Scope]
    protected function eligibleForMonitorReview(Builder $query, User $student, int $classGroupId, int $monitorId): void
    {
        $now = CarbonImmutable::now(Slot::TIMEZONE);

        $query
            ->where('user_id', $student->id)
            ->where('status', '!=', BookingStatus::Cancelled)
            ->whereHas('slot', fn (Builder $slots) => $slots
                ->where('class_group_id', $classGroupId)
                ->where('monitor_id', $monitorId)
                ->where('ends_at', '>=', $now->startOfMonth()->utc())
                ->where('ends_at', '<=', $now->utc()));
    }
}
