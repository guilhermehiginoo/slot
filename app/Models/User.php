<?php

namespace App\Models;

use App\Enums\Role;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\{Fillable, Hidden, Scope};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\{BelongsToMany, HasMany};
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\{Carbon, Str};

/**
 * @property int $id
 * @property string $name
 * @property string $search_name
 * @property string $email
 * @property Role $role
 * @property CarbonImmutable|null $admin_since
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => Role::Student->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => Role::class,
            'admin_since'       => 'datetime',
        ];
    }

    public static function normalizeName(string $name): string
    {
        return Str::lower(Str::ascii($name));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::set(fn (string $value) => [
            'name'        => $value,
            'search_name' => self::normalizeName($value),
        ]);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /**
     * @return BelongsToMany<ClassGroup, $this>
     */
    public function taughtClassGroups(): BelongsToMany
    {
        return $this->belongsToMany(ClassGroup::class);
    }

    /**
     * @return BelongsToMany<ClassGroup, $this, ClassMonitor>
     */
    public function monitoredClassGroups(): BelongsToMany
    {
        return $this->belongsToMany(ClassGroup::class, 'class_monitor')
            ->using(ClassMonitor::class)
            ->wherePivotNull('removed_at')
            ->withPivot(['id', 'appointed_by', 'appointed_at']);
    }

    /**
     * @return HasMany<MonitorInvitation, $this>
     */
    public function monitorInvitations(): HasMany
    {
        return $this->hasMany(MonitorInvitation::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<RoomReservation, $this>
     */
    public function roomReservations(): HasMany
    {
        return $this->hasMany(RoomReservation::class);
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function teaching(Builder $query): void
    {
        $query->where('role', Role::Professor)
            ->whereHas('taughtClassGroups', fn (Builder $query) => $query->offered());
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function monitoring(Builder $query): void
    {
        $query->where('role', Role::Student)
            ->whereHas('monitoredClassGroups', fn (Builder $query) => $query->offered());
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function listedInDirectory(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->teaching()->orWhere(fn (Builder $query) => $query->monitoring()));
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function searchName(Builder $query, ?string $term): void
    {
        if ($term !== null) {
            $query->whereLike('search_name', '%' . self::normalizeName($term) . '%');
        }
    }
}
