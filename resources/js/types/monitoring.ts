import type { CourseSummary } from './professor';
import type { Role } from './auth';

export type MonitorAppointment = {
    id: number;
    subject: string | null;
    student: {
        id: number;
        name: string;
        role: Role;
    };
    slot: {
        starts_at: string;
        ends_at: string;
        location: string;
        class_group: string;
        course: CourseSummary;
    };
};

export type MonitorAttendance = MonitorAppointment & {
    status: 'confirmed' | 'attended' | 'no_show';
};

export type MonitorInvitationStatus =
    | 'pending'
    | 'accepted'
    | 'declined'
    | 'revoked';

export type StudentInvitation = {
    id: number;
    classGroup: {
        number: string;
        course: CourseSummary;
    };
    invitedBy: string;
    created_at: string;
};

export type MonitorCandidate = {
    id: number;
    name: string;
    email: string;
};

export type MonitorApplicationStatus = 'pending' | 'approved' | 'rejected';
