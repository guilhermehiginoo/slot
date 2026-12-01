export type BookingStatus = 'confirmed' | 'cancelled' | 'attended' | 'no_show';

export type StudentBooking = {
    id: number;
    subject: string | null;
    status: BookingStatus;
    can_review: boolean;
    slot: {
        id: number;
        starts_at: string;
        ends_at: string;
        location: string;
        cancelled: boolean;
        monitor: string;
        class_group: string;
        course: {
            code: string;
            name: string;
        };
    };
};
