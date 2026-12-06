export type AvailableRoom = {
    id: number;
    building: string;
    floor: number;
    name: string;
    type: 'classroom' | 'lab' | 'study_room' | 'auditorium';
    capacity: number;
    is_active: boolean;
};

export type RoomSearchFilters = {
    starts_at: string | null;
    ends_at: string | null;
    capacity: number | null;
    building: string | null;
};

export type RoomReservationOption = {
    id: number;
    room_id: number;
    room: string;
    starts_at: string;
    ends_at: string;
};

export type RoomScheduleReservation = {
    id: number;
    starts_at: string;
    ends_at: string;
    purpose: string | null;
    responsible: string;
    is_owner: boolean;
    has_active_slot: boolean;
    can_cancel: boolean;
};

export type RoomSchedule = {
    id: number;
    building: string;
    name: string;
    floor: number;
    type: AvailableRoom['type'];
    capacity: number;
    is_active: boolean;
};
