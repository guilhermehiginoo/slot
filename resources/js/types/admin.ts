import type { Role } from '@/types/auth';

export type AdminUser = {
    id: number;
    name: string;
    email: string;
    role: Role;
};

export type AdminCourse = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    archived_at: string | null;
};

export type CourseOption = {
    id: number;
    code: string;
    name: string;
};

export type ProfessorOption = {
    id: number;
    name: string;
};

export type RoomOption = {
    id: number;
    building: string;
    name: string;
    is_active?: boolean;
};

export type AdminClassGroup = {
    id: number;
    semester: string;
    number: string;
    schedule: string;
    course: CourseOption;
    room: RoomOption | null;
    professors: ProfessorOption[];
};

export type AdminRoom = {
    id: number;
    building: string;
    floor: number;
    name: string;
    type: 'classroom' | 'lab' | 'study_room' | 'auditorium';
    capacity: number;
    is_active: boolean;
};

export type RoomImportError = {
    line: number;
    reason: string;
};

export type RoomImportReport = {
    created: number;
    updated: number;
    ignored: number;
    invalid: number;
    valid?: number;
    preview?: boolean;
    errors: RoomImportError[];
};
