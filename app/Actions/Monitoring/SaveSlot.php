<?php

namespace App\Actions\Monitoring;

use App\Models\{ClassGroup, RoomReservation, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

class SaveSlot
{
    /** @param array<string, mixed> $data */
    public function handle(User $monitor, ClassGroup $classGroup, array $data, ?Slot $slot = null): int
    {
        $startsAt = CarbonImmutable::parse((string) $data['starts_at'], Slot::TIMEZONE);
        $endsAt   = CarbonImmutable::parse((string) $data['ends_at'], Slot::TIMEZONE);
        $weeks    = (int) ($data['weeks'] ?? 1);

        return DB::transaction(function () use ($monitor, $classGroup, $data, $slot, $startsAt, $endsAt, $weeks): int {
            User::query()->lockForUpdate()->findOrFail($monitor->id);
            Gate::forUser($monitor)->authorize('create', [Slot::class, $classGroup]);

            if ($slot !== null) {
                $this->ensureEditable($slot);
            }

            if ($startsAt->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages(['starts_at' => 'O horário precisa começar no futuro']);
            }

            $roomReservation = $this->roomReservation($monitor, $data, $startsAt, $endsAt, $weeks);

            if ($weeks > 1 && $endsAt->greaterThan($startsAt->addWeek())) {
                throw ValidationException::withMessages(['starts_at' => 'Este horário se sobrepõe a outro horário seu']);
            }

            $occurrences = [];

            for ($week = 0; $week < $weeks; $week++) {
                $occurrences[] = [
                    'class_group_id' => $classGroup->id,
                    'monitor_id'     => $monitor->id,
                    'starts_at'      => $startsAt->addWeeks($week)->utc(),
                    'ends_at'        => $endsAt->addWeeks($week)->utc(),
                    'location'       => $roomReservation === null
                        ? $data['location']
                        : "{$roomReservation->room->building} {$roomReservation->room->name}",
                    'room_id' => $roomReservation === null
                        ? ($data['room_id'] ?? null)
                        : $roomReservation->room_id,
                    'room_reservation_id' => $roomReservation?->id,
                    'capacity'            => $data['capacity'],
                ];
            }

            $overlaps = Slot::query()->active()
                ->where('monitor_id', $monitor->id)
                ->when($slot !== null, fn ($query) => $query->whereKeyNot($slot?->id))
                ->where(function ($query) use ($occurrences): void {
                    foreach ($occurrences as $occurrence) {
                        $query->orWhere(fn ($interval) => $interval
                            ->where('starts_at', '<', $occurrence['ends_at'])
                            ->where('ends_at', '>', $occurrence['starts_at']));
                    }
                })
                ->exists();

            if ($overlaps) {
                throw ValidationException::withMessages(['starts_at' => 'Este horário se sobrepõe a outro horário seu']);
            }

            if ($slot === null) {
                $timestamp = now();
                $rows      = array_map(
                    fn (array $occurrence) => $occurrence + ['created_at' => $timestamp, 'updated_at' => $timestamp],
                    $occurrences,
                );
                Slot::query()->insert($rows);
            } else {
                $slot->update($occurrences[0]);
            }

            return $weeks;
        }, attempts: 3);
    }

    /**
     * @throws ValidationException
     */
    private function ensureEditable(Slot $slot): void
    {
        $lockedSlot = Slot::query()->lockForUpdate()->findOrFail($slot->id);

        if ($lockedSlot->cancelled_at !== null) {
            throw ValidationException::withMessages(['starts_at' => 'Este horário já foi cancelado']);
        }

        if ($lockedSlot->activeBookings()->exists()) {
            throw ValidationException::withMessages([
                'starts_at' => 'Este horário já tem agendamentos e não pode ser editado. Para mudar, cancele o horário.',
            ]);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function roomReservation(
        User $monitor,
        array $data,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        int $weeks,
    ): ?RoomReservation {
        if (empty($data['room_reservation_id'])) {
            return null;
        }

        $reservation = RoomReservation::query()
            ->active()
            ->with('room')
            ->lockForUpdate()
            ->find((int) $data['room_reservation_id']);

        if ($reservation === null || $reservation->user_id !== $monitor->id) {
            throw ValidationException::withMessages([
                'room_reservation_id' => 'Selecione uma reserva ativa sua',
            ]);
        }

        if ($startsAt->lessThan($reservation->starts_at) || $endsAt->greaterThan($reservation->ends_at)) {
            throw ValidationException::withMessages([
                'room_reservation_id' => 'A reserva precisa cobrir todo o horário de monitoria',
            ]);
        }

        if ($weeks > 1) {
            throw ValidationException::withMessages([
                'room_reservation_id' => 'Uma reserva não pode ser usada em horários recorrentes',
            ]);
        }

        return $reservation;
    }
}
