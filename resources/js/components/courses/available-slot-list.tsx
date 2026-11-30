import { SlotSeats } from '@/components/courses/slot-seats';
import { formatSlotPeriod } from '@/lib/dates';
import type { AvailableSlot } from '@/types';

export function AvailableSlotList({ slots }: { slots: AvailableSlot[] }) {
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
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
