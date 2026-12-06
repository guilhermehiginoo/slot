<?php

namespace App\Models;

use App\Enums\RoomType;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $building
 * @property int $floor
 * @property string $name
 * @property RoomType $type
 * @property int $capacity
 * @property bool $is_active
 */
#[Fillable(['building', 'floor', 'name', 'type', 'capacity', 'is_active'])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type'      => RoomType::class,
            'capacity'  => 'integer',
            'floor'     => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<ClassGroup, $this> */
    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }

    /** @return HasMany<Slot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(Slot::class);
    }

    /** @return HasMany<RoomReservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(RoomReservation::class);
    }
}
