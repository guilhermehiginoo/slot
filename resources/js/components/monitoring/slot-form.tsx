import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import SlotController from '@/actions/App/Http/Controllers/Monitoring/SlotController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatSlotPeriod } from '@/lib/dates';
import type { RoomOption, RoomReservationOption } from '@/types';

const noRoom = 'none';
const noReservation = 'none';
const slotOffset = '-03:00';

export type SlotGroup = { id: number; label: string };

export type MonitorSlot = {
    id: number;
    group: string;
    group_id: number;
    starts_at: string;
    ends_at: string;
    location: string;
    room: RoomOption | null;
    room_reservation_id: number | null;
    capacity: number;
    cancelled: boolean;
    booked_seats: number;
    ended: boolean;
    editable: boolean;
};

const fields = [
    { name: 'starts_at', label: 'Início', type: 'datetime-local' },
    { name: 'ends_at', label: 'Fim', type: 'datetime-local' },
    { name: 'location', label: 'Local ou link online', type: 'text' },
    { name: 'capacity', label: 'Vagas', type: 'number' },
] as const;

export function SlotForm({
    groups,
    rooms,
    reservations,
    slot,
    onClose,
}: {
    groups: SlotGroup[];
    rooms: RoomOption[];
    reservations: RoomReservationOption[];
    slot: MonitorSlot | null;
    onClose: () => void;
}) {
    const roomOptions =
        slot?.room && !rooms.some((room) => room.id === slot.room?.id)
            ? [slot.room, ...rooms]
            : rooms;

    const form = useForm({
        classGroup: slot?.group_id ?? groups[0]?.id ?? 0,
        starts_at: slot?.starts_at ?? '',
        ends_at: slot?.ends_at ?? '',
        location: slot?.location ?? '',
        room_id: slot?.room ? String(slot.room.id) : '',
        room_reservation_id: slot?.room_reservation_id?.toString() ?? '',
        capacity: slot ? String(slot.capacity) : '1',
        repeat: false,
        weeks: '2',
    });

    const selectedReservation = reservations.find(
        (reservation) =>
            reservation.id.toString() === form.data.room_reservation_id,
    );
    const eligibleReservations = reservations.filter(
        (reservation) =>
            reservation.starts_at <= form.data.starts_at &&
            reservation.ends_at >= form.data.ends_at,
    );

    function updateDate(name: 'starts_at' | 'ends_at', value: string) {
        const startsAt = name === 'starts_at' ? value : form.data.starts_at;
        const endsAt = name === 'ends_at' ? value : form.data.ends_at;

        form.setData(name, value);

        if (
            selectedReservation &&
            (!startsAt ||
                !endsAt ||
                selectedReservation.starts_at > startsAt ||
                selectedReservation.ends_at < endsAt)
        ) {
            form.setData('room_reservation_id', '');
            form.setData('location', '');
        }
    }

    function handleRoomChange(value: string) {
        const nextRoomId = value === noRoom ? '' : value;

        form.setData((previous) => {
            const chosen = roomOptions.find(
                (room) => String(room.id) === nextRoomId,
            );
            const previousRoom = roomOptions.find(
                (room) => String(room.id) === previous.room_id,
            );
            const previousAutoLocation = previousRoom
                ? `${previousRoom.building} ${previousRoom.name}`
                : '';
            const shouldAutofillLocation =
                chosen &&
                (previous.location.trim() === '' ||
                    previous.location === previousAutoLocation);

            return {
                ...previous,
                room_id: nextRoomId,
                location: shouldAutofillLocation
                    ? `${chosen.building} ${chosen.name}`
                    : previous.location,
            };
        });
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const {
            starts_at,
            ends_at,
            location,
            room_id,
            capacity,
            repeat,
            weeks,
            room_reservation_id,
        } = form.data;
        const data = {
            starts_at,
            ends_at,
            location: selectedReservation?.room ?? location,
            room_id:
                selectedReservation?.room_id ??
                (room_id ? Number(room_id) : null),
            room_reservation_id: room_reservation_id
                ? Number(room_reservation_id)
                : null,
            capacity,
        };

        form.transform(() => (slot || !repeat ? data : { ...data, weeks }));
        form.submit(
            slot
                ? SlotController.update(slot.id)
                : SlotController.store(form.data.classGroup),
            { preserveScroll: true, onSuccess: onClose },
        );
    }

    return (
        <form onSubmit={submit} className="space-y-4">
            <div className="space-y-2">
                <Label htmlFor="slot-group">Turma</Label>
                <select
                    id="slot-group"
                    className="h-11 w-full rounded-md border border-input bg-background pr-10 pl-3 text-sm focus-visible:ring-2 focus-visible:ring-ring"
                    value={form.data.classGroup}
                    onChange={(event) =>
                        form.setData('classGroup', Number(event.target.value))
                    }
                    disabled={slot !== null}
                    required
                >
                    {groups.map((group) => (
                        <option key={group.id} value={group.id}>
                            {group.label}
                        </option>
                    ))}
                </select>
            </div>
            <div className="space-y-2">
                <Label htmlFor="slot-room">Sala (opcional)</Label>
                <Select
                    value={form.data.room_id || noRoom}
                    onValueChange={handleRoomChange}
                    disabled={selectedReservation !== undefined}
                >
                    <SelectTrigger
                        id="slot-room"
                        className="min-h-11 w-full"
                        aria-invalid={Boolean(form.errors.room_id)}
                        aria-describedby={
                            form.errors.room_id ? 'room_id-error' : undefined
                        }
                    >
                        <SelectValue placeholder="Selecione uma sala" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={noRoom}>
                            Nenhuma sala (online ou outro local)
                        </SelectItem>
                        {roomOptions.map((room) => (
                            <SelectItem key={room.id} value={String(room.id)}>
                                {room.building} · {room.name}
                                {room.is_active === false ? ' (Inativa)' : ''}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <InputError id="room_id-error" message={form.errors.room_id} />
            </div>
            <p className="text-sm text-muted-foreground">
                Datas e horários no fuso de Natal.
            </p>
            <div className="grid gap-4 sm:grid-cols-2">
                {fields.map(({ name, label, type }) => (
                    <div key={name} className="min-w-0 space-y-2">
                        <Label htmlFor={name}>{label}</Label>
                        <Input
                            id={name}
                            type={type}
                            value={form.data[name]}
                            onChange={(event) =>
                                name === 'starts_at' || name === 'ends_at'
                                    ? updateDate(name, event.target.value)
                                    : form.setData(name, event.target.value)
                            }
                            min={type === 'number' ? 1 : undefined}
                            maxLength={type === 'text' ? 255 : undefined}
                            aria-invalid={Boolean(form.errors[name])}
                            aria-describedby={
                                form.errors[name] ? `${name}-error` : undefined
                            }
                            className="h-11 min-w-0"
                            readOnly={
                                name === 'location' &&
                                selectedReservation !== undefined
                            }
                            required
                        />
                        <InputError
                            id={`${name}-error`}
                            message={form.errors[name]}
                        />
                    </div>
                ))}
            </div>
            <div className="space-y-2">
                <Label htmlFor="slot-room-reservation">
                    Reserva de sala (opcional)
                </Label>
                <Select
                    value={form.data.room_reservation_id || noReservation}
                    onValueChange={(value) => {
                        const reservationId =
                            value === noReservation ? '' : value;
                        const reservation = eligibleReservations.find(
                            (option) => option.id.toString() === reservationId,
                        );

                        form.setData((previous) => ({
                            ...previous,
                            room_reservation_id: reservationId,
                            room_id: reservation
                                ? String(reservation.room_id)
                                : previous.room_id,
                            location: reservation?.room ?? '',
                            repeat: reservationId ? false : previous.repeat,
                        }));
                    }}
                >
                    <SelectTrigger
                        id="slot-room-reservation"
                        className="min-h-11 w-full"
                        aria-invalid={Boolean(form.errors.room_reservation_id)}
                        aria-describedby={
                            form.errors.room_reservation_id
                                ? 'room-reservation-error'
                                : undefined
                        }
                    >
                        <SelectValue placeholder="Sem reserva" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={noReservation}>
                            Sem reserva · informar local abaixo
                        </SelectItem>
                        {eligibleReservations.map((reservation) => (
                            <SelectItem
                                key={reservation.id}
                                value={reservation.id.toString()}
                            >
                                {reservation.room} ·{' '}
                                {formatSlotPeriod(
                                    `${reservation.starts_at}${slotOffset}`,
                                    `${reservation.ends_at}${slotOffset}`,
                                )}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <InputError
                    id="room-reservation-error"
                    message={form.errors.room_reservation_id}
                />
            </div>
            {!slot && (
                <div className="space-y-3">
                    <div className="flex min-h-11 items-center gap-2">
                        <Checkbox
                            id="slot-repeat"
                            checked={form.data.repeat}
                            disabled={form.data.room_reservation_id !== ''}
                            onCheckedChange={(checked) =>
                                form.setData('repeat', checked === true)
                            }
                        />
                        <Label htmlFor="slot-repeat">
                            Repetir semanalmente
                        </Label>
                    </div>
                    {form.data.room_reservation_id && (
                        <p className="text-sm text-muted-foreground">
                            Uma reserva cobre um único horário. Remova a reserva
                            para repetir semanalmente.
                        </p>
                    )}
                    {form.data.repeat && (
                        <div className="space-y-2">
                            <Label htmlFor="slot-weeks">Total de semanas</Label>
                            <Input
                                id="slot-weeks"
                                type="number"
                                min={2}
                                max={52}
                                value={form.data.weeks}
                                onChange={(event) =>
                                    form.setData('weeks', event.target.value)
                                }
                                aria-invalid={Boolean(form.errors.weeks)}
                                aria-describedby={
                                    form.errors.weeks
                                        ? 'slot-weeks-error'
                                        : undefined
                                }
                                className="h-11"
                                required
                            />
                            <InputError
                                id="slot-weeks-error"
                                message={form.errors.weeks}
                            />
                        </div>
                    )}
                </div>
            )}
            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    onClick={onClose}
                    className="min-h-11"
                >
                    Voltar
                </Button>
                <Button
                    type="submit"
                    disabled={form.processing}
                    className="min-h-11"
                >
                    {slot ? 'Salvar alterações' : 'Publicar horário'}
                </Button>
            </DialogFooter>
        </form>
    );
}
