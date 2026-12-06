import type { RoomImportReport } from '@/types/admin';
import type { Auth } from '@/types/auth';
import type { FlashToast } from '@/types/ui';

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
        flashDataType: {
            toast?: FlashToast;
            roomImport?: RoomImportReport;
        };
    }
}
