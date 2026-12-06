<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\SlotFactory;
use Illuminate\Database\Eloquent\Attributes\{Fillable, Scope};
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

/**
 * @property int $id
 * @property int $monitor_id
 * @property int $class_group_id
 * @property int|null $room_id
 * @property int|null $room_reservation_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property CarbonImmutable|null $cancelled_at
 * @property string $location
 * @property int $capacity
 * @property-read int|null $booked_seats
 */
#[Fillable(['class_group_id', 'monitor_id', 'room_id', 'room_reservation_id', 'starts_at', 'ends_at', 'location', 'capacity', 'cancelled_at'])]
class Slot extends Model
{
    /** @use HasFactory<SlotFactory> */
    use HasFactory;

    public const string TIMEZONE = 'America/Fortaleza';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_at'    => 'immutable_datetime',
            'ends_at'      => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<ClassGroup, $this> */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    /** @return BelongsTo<User, $this> */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'monitor_id');
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return BelongsTo<RoomReservation, $this> */
    public function roomReservation(): BelongsTo
    {
        return $this->belongsTo(RoomReservation::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<Booking, $this> */
    public function activeBookings(): HasMany
    {
        return $this->bookings()->active();
    }

    public function remainingSeats(): int
    {
        return max(0, $this->capacity - (int) $this->booked_seats);
    }

    /** @param Builder<Slot> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    /** @param Builder<Slot> $query */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('starts_at', '>', now());
    }

    /** @param Builder<Slot> $query */
    #[Scope]
    protected function startingBetween(Builder $query, ?CarbonImmutable $from, ?CarbonImmutable $to): void
    {
        $query
            ->when($from, fn (Builder $query, CarbonImmutable $from) => $query->where('starts_at', '>=', $from))
            ->when($to, fn (Builder $query, CarbonImmutable $to) => $query->where('starts_at', '<=', $to));
    }

    /** @param Builder<Slot> $query */
    #[Scope]
    protected function ofCurrentSemester(Builder $query, Course $course): void
    {
        $query->whereIn('class_group_id', $course->classGroups()->currentSemester()->select('id'));
    }
}
