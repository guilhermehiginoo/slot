import type { BookingStatus, StudentBooking } from '@/types';

type BookingStatusMeta = {
    label: string;
    variant: 'default' | 'secondary' | 'outline';
};

export const bookingStatusMeta: Record<BookingStatus, BookingStatusMeta> = {
    confirmed: { label: 'Confirmado', variant: 'outline' },
    cancelled: { label: 'Cancelado', variant: 'secondary' },
    attended: { label: 'Atendido', variant: 'default' },
    no_show: { label: 'Faltou', variant: 'secondary' },
};

const cancelledByMonitor: BookingStatusMeta = {
    label: 'Cancelado pelo monitor',
    variant: 'secondary',
};

export function bookingStatusOf(booking: StudentBooking): BookingStatusMeta {
    return booking.slot.cancelled
        ? cancelledByMonitor
        : bookingStatusMeta[booking.status];
}
