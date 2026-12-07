import { useState } from 'react';
import { BookSlotDialog } from '@/components/courses/book-slot-dialog';
import { SlotSeats } from '@/components/courses/slot-seats';
import { Button } from '@/components/ui/button';
import { formatSlotPeriod } from '@/lib/dates';
import type { AvailableSlot } from '@/types';

type Props = {
    slots: AvailableSlot[];
    canBook?: boolean;
};

export function AvailableSlotList({ slots, canBook = true }: Props) {
    const [selectedSlot, setSelectedSlot] = useState<AvailableSlot | null>(
        null,
    );

    return (
        <>
            <ul className="grid gap-3 md:grid-cols-2 lg:hidden">
                {slots.map((slot) => (
                    <li
                        key={slot.id}
                        className="flex flex-col gap-2 rounded-xl border bg-card p-4"
                    >
                        <span className="font-semibold">
                            {formatSlotPeriod(slot.starts_at, slot.ends_at)}
                        </span>
                        <p className="text-sm">
                            {slot.monitor} · Turma {slot.class_group}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {slot.location}
                        </p>
                        <div className="text-sm">
                            <SlotSeats slot={slot} />
                        </div>
                        {canBook && slot.remaining_seats > 0 && (
                            <Button
                                type="button"
                                className="mt-1 h-11 w-full"
                                onClick={() => setSelectedSlot(slot)}
                            >
                                Agendar
                            </Button>
                        )}
                    </li>
                ))}
            </ul>

            <div className="hidden overflow-hidden rounded-xl border bg-card lg:block">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="px-4 py-3 font-medium">Monitor</th>
                            <th className="px-4 py-3 font-medium">Turma</th>
                            <th className="px-4 py-3 font-medium">
                                Data e hora
                            </th>
                            <th className="px-4 py-3 font-medium">Local</th>
                            <th className="px-4 py-3 font-medium">Vagas</th>
                            <th className="px-4 py-3 text-right font-medium">
                                Ações
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {slots.map((slot) => (
                            <tr key={slot.id}>
                                <td className="px-4 py-4 font-semibold">
                                    {slot.monitor}
                                </td>
                                <td className="px-4 py-4">
                                    {slot.class_group}
                                </td>
                                <td className="px-4 py-4">
                                    {formatSlotPeriod(
                                        slot.starts_at,
                                        slot.ends_at,
                                    )}
                                </td>
                                <td className="px-4 py-4">{slot.location}</td>
                                <td className="px-4 py-4">
                                    <SlotSeats slot={slot} />
                                </td>
                                <td className="px-4 py-4 text-right">
                                    {canBook && slot.remaining_seats > 0 && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            className="min-h-11"
                                            onClick={() =>
                                                setSelectedSlot(slot)
                                            }
                                        >
                                            Agendar
                                        </Button>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <BookSlotDialog
                slot={selectedSlot}
                onClose={() => setSelectedSlot(null)}
            />
        </>
    );
}
