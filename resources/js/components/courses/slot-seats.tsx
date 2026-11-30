import { Badge } from '@/components/ui/badge';
import type { AvailableSlot } from '@/types';

export function SlotSeats({ slot }: { slot: AvailableSlot }) {
    if (slot.remaining_seats === 0) {
        return <Badge variant="secondary">Lotado</Badge>;
    }

    const unit = slot.capacity === 1 ? 'vaga' : 'vagas';

    return (
        <span>
            {slot.remaining_seats} de {slot.capacity} {unit}
        </span>
    );
}
