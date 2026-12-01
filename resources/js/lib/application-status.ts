import type { MonitorApplicationStatus } from '@/types';

export const applicationStatusLabels: Record<MonitorApplicationStatus, string> =
    {
        pending: 'Pendente',
        approved: 'Aprovada',
        rejected: 'Recusada',
    };
