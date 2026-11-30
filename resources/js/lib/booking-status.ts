import type { BookingStatus } from '@/types';

export const bookingStatusMeta: Record<
    BookingStatus,
    { label: string; variant: 'default' | 'secondary' | 'outline' }
> = {
    confirmed: { label: 'Confirmado', variant: 'outline' },
    cancelled: { label: 'Cancelado', variant: 'secondary' },
    attended: { label: 'Atendido', variant: 'default' },
    no_show: { label: 'Faltou', variant: 'secondary' },
};
