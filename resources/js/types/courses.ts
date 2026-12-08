import type { MonitorApplicationStatus } from './monitoring';

export type CourseSearchResult = {
    code: string;
    name: string;
    monitors_count: number;
    open_slots_count: number;
};

export type CourseFilter = 'all' | 'with_monitors' | 'with_slots';

export type CourseFilters = {
    search: string | null;
    filter: CourseFilter;
};

export type CourseDetails = {
    code: string;
    name: string;
    description: string | null;
    workload_hours: number | null;
};

export type CourseClassGroup = {
    id: number;
    number: string;
    schedule: string;
    professors: string[];
    monitors: string[];
    is_monitor: boolean;
    can_apply: boolean;
    application: {
        status: MonitorApplicationStatus;
        rejection_reason: string | null;
    } | null;
};

export type AvailableSlot = {
    id: number;
    monitor: string;
    class_group: string;
    starts_at: string;
    ends_at: string;
    location: string;
    capacity: number;
    remaining_seats: number;
};

export type SlotPeriodFilters = {
    from: string | null;
    to: string | null;
};
