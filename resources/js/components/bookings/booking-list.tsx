import { Link } from '@inertiajs/react';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import { CancelBookingDialog } from '@/components/bookings/cancel-booking-dialog';
import { Badge } from '@/components/ui/badge';
import { bookingStatusMeta } from '@/lib/booking-status';
import { formatSlotPeriod } from '@/lib/dates';
import type { StudentBooking } from '@/types';

export function BookingList({ bookings }: { bookings: StudentBooking[] }) {
    return (
        <>
            <ul className="grid gap-3 md:grid-cols-2 lg:hidden">
                {bookings.map((booking) => {
                    const status = bookingStatusMeta[booking.status];

                    return (
                        <li
                            key={booking.id}
                            className="flex flex-col gap-2 rounded-xl border bg-card p-4"
                        >
                            <div className="flex items-start justify-between gap-2">
                                <Link
                                    href={CourseController.show(
                                        booking.slot.course.code,
                                    )}
                                    className="font-semibold hover:underline"
                                >
                                    {booking.slot.course.code} · Turma{' '}
                                    {booking.slot.class_group}
                                </Link>
                                <Badge variant={status.variant}>
                                    {status.label}
                                </Badge>
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {booking.slot.course.name}
                            </p>
                            <p className="text-sm font-medium">
                                {formatSlotPeriod(
                                    booking.slot.starts_at,
                                    booking.slot.ends_at,
                                )}
                            </p>
                            <p className="text-sm">
                                Monitor: {booking.slot.monitor} ·{' '}
                                {booking.slot.location}
                            </p>
                            {booking.subject && (
                                <p className="text-sm text-muted-foreground">
                                    Assunto: {booking.subject}
                                </p>
                            )}
                            {booking.status === 'confirmed' &&
                                !booking.slot.cancelled && (
                                    <div className="pt-1">
                                        <CancelBookingDialog
                                            bookingId={booking.id}
                                        />
                                    </div>
                                )}
                        </li>
                    );
                })}
            </ul>

            <div className="hidden overflow-hidden rounded-xl border bg-card lg:block">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="px-4 py-3 font-medium">
                                Disciplina
                            </th>
                            <th className="px-4 py-3 font-medium">Monitor</th>
                            <th className="px-4 py-3 font-medium">
                                Data e hora
                            </th>
                            <th className="px-4 py-3 font-medium">Local</th>
                            <th className="px-4 py-3 font-medium">Assunto</th>
                            <th className="px-4 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {bookings.map((booking) => {
                            const status = bookingStatusMeta[booking.status];

                            return (
                                <tr key={booking.id}>
                                    <td className="px-4 py-4">
                                        <Link
                                            href={CourseController.show(
                                                booking.slot.course.code,
                                            )}
                                            className="font-semibold hover:underline"
                                        >
                                            {booking.slot.course.code} ·{' '}
                                            {booking.slot.class_group}
                                        </Link>
                                        <div className="text-xs text-muted-foreground">
                                            {booking.slot.course.name}
                                        </div>
                                    </td>
                                    <td className="px-4 py-4">
                                        {booking.slot.monitor}
                                    </td>
                                    <td className="px-4 py-4">
                                        {formatSlotPeriod(
                                            booking.slot.starts_at,
                                            booking.slot.ends_at,
                                        )}
                                    </td>
                                    <td className="px-4 py-4">
                                        {booking.slot.location}
                                    </td>
                                    <td className="max-w-xs px-4 py-4 text-muted-foreground">
                                        {booking.subject ?? '—'}
                                    </td>
                                    <td className="px-4 py-4">
                                        <div className="flex flex-col items-start gap-2">
                                            <Badge variant={status.variant}>
                                                {status.label}
                                            </Badge>
                                            {booking.status === 'confirmed' &&
                                                !booking.slot.cancelled && (
                                                    <CancelBookingDialog
                                                        bookingId={booking.id}
                                                    />
                                                )}
                                        </div>
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
        </>
    );
}
