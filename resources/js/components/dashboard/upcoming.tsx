import type { NavItem } from '@/types';
import { formatSlotPeriod } from '@/lib/dates';
import { DashboardSection } from '@/components/dashboard/section';

export type UpcomingBooking = {
    id: number;
    classGroupId: number;
    course: string;
    classGroup: string;
    startsAt: string;
    endsAt: string;
};

function bySlot(bookings: UpcomingBooking[]) {
    const slots = new Map<string, UpcomingBooking & { count: number }>();

    for (const booking of bookings) {
        const key = `${booking.startsAt}|${booking.endsAt}`;
        const slot = slots.get(key);

        if (slot) {
            slot.count++;
        } else {
            slots.set(key, { ...booking, count: 1 });
        }
    }

    return [...slots.values()];
}

export function Upcoming({
    bookings,
    title,
    action,
    emptyMessage,
    grouped = false,
}: {
    bookings: UpcomingBooking[];
    title: string;
    action: NavItem;
    emptyMessage: string;
    grouped?: boolean;
}) {
    const groups = new Map<number | null, UpcomingBooking[]>();

    for (const booking of bookings) {
        const key = grouped ? booking.classGroupId : null;
        const group = groups.get(key) ?? [];
        group.push(booking);
        groups.set(key, group);
    }

    return (
        <DashboardSection title={title} action={action}>
            {bookings.length === 0 && (
                <p className="text-sm text-muted-foreground">{emptyMessage}</p>
            )}
            {[...groups].map(([id, group]) => (
                <div
                    key={id ?? 'all'}
                    className="border-t py-2 first:border-t-0"
                >
                    {grouped && (
                        <h3 className="mb-1 font-medium">
                            {group[0].course} · Turma {group[0].classGroup}
                        </h3>
                    )}
                    <ul className="divide-y">
                        {(grouped
                            ? bySlot(group)
                            : group.map((booking) => ({ ...booking, count: 1 }))
                        ).map((booking) => (
                            <li
                                key={booking.id}
                                className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-2 text-sm"
                            >
                                {!grouped && (
                                    <span className="font-medium">
                                        {booking.course} · Turma{' '}
                                        {booking.classGroup}
                                    </span>
                                )}
                                <span className="text-muted-foreground">
                                    {formatSlotPeriod(
                                        booking.startsAt,
                                        booking.endsAt,
                                    )}
                                </span>
                                {grouped && (
                                    <span className="text-xs font-medium text-primary">
                                        {booking.count === 1
                                            ? '1 aluno'
                                            : `${booking.count} alunos`}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            ))}
        </DashboardSection>
    );
}
