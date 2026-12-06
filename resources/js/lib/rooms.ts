import type { AdminRoom } from '@/types';

export const roomTypeLabels: Record<AdminRoom['type'], string> = {
    classroom: 'Sala de aula',
    lab: 'Laboratório',
    study_room: 'Sala de estudo',
    auditorium: 'Auditório',
};
