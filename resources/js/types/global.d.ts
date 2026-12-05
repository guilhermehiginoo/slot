import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            canManageSlots: boolean;
            canReserveRooms: boolean;
            canViewMonitorReviews: boolean;
            canViewAppointments: boolean;
            unreadMessages: number;
            currentSemester: string;
            [key: string]: unknown;
        };
    }
}
