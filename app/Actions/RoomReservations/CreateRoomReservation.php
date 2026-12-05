<?php

namespace App\Actions\RoomReservations;

use App\Models\{Room, RoomReservation, User};
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateRoomReservation
{
    /** @param array{room_id: int|string, starts_at: string, ends_at: string, purpose?: string|null} $data */
    public function handle(User $user, array $data): RoomReservation
    {
        $startsAt = CarbonImmutable::parse($data['starts_at'], 'America/Fortaleza');
        $endsAt   = CarbonImmutable::parse($data['ends_at'], 'America/Fortaleza');
        $roomId   = (int) $data['room_id'];

        if ($startsAt->lessThanOrEqualTo(now('America/Fortaleza'))) {
            throw ValidationException::withMessages(['starts_at' => 'O horário precisa começar no futuro']);
        }

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => 'O fim deve ser posterior ao início']);
        }

        try {
            return DB::transaction(function () use ($user, $data, $startsAt, $endsAt, $roomId): RoomReservation {
                $room = Room::query()->lockForUpdate()->findOrFail($roomId);

                if (!$room->is_active) {
                    throw ValidationException::withMessages(['room_id' => 'Esta sala não está ativa']);
                }

                if ($this->hasConflict($room->id, $startsAt, $endsAt)) {
                    throw $this->conflict($room);
                }

                return RoomReservation::query()->create([
                    'room_id'   => $room->id,
                    'user_id'   => $user->id,
                    'starts_at' => $startsAt->utc(),
                    'ends_at'   => $endsAt->utc(),
                    'purpose'   => $data['purpose'] ?? null,
                ]);
            }, attempts: 3);
        } catch (QueryException $exception) {
            if (!$this->isSqliteLockException($exception)) {
                throw $exception;
            }

            $room = Room::query()->findOrFail($roomId);

            if ($this->hasConflict($room->id, $startsAt, $endsAt)) {
                throw $this->conflict($room);
            }

            throw new HttpException(503, 'A sala está sendo reservada por outra pessoa. Tente novamente.', $exception);
        }
    }

    private function hasConflict(int $roomId, CarbonImmutable $startsAt, CarbonImmutable $endsAt): bool
    {
        return RoomReservation::query()->active()
            ->where('room_id', $roomId)
            ->where('starts_at', '<', $endsAt->utc())
            ->where('ends_at', '>', $startsAt->utc())
            ->exists();
    }

    private function conflict(Room $room): ValidationException
    {
        return ValidationException::withMessages([
            'starts_at' => "A {$room->building} {$room->name} já está reservada neste horário",
        ]);
    }

    private function isSqliteLockException(QueryException $exception): bool
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return false;
        }

        $message = strtolower($exception->getMessage());

        return str_contains($message, 'database is locked')
            || str_contains($message, 'database is busy');
    }
}
