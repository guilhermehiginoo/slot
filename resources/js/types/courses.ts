export type CourseSearchResult = {
    code: string;
    name: string;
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
