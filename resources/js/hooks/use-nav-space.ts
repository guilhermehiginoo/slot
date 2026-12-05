import { usePage } from '@inertiajs/react';
import ClassGroupController from '@/actions/App/Http/Controllers/Admin/ClassGroupController';
import AdminCourseController from '@/actions/App/Http/Controllers/Admin/CourseController';
import BookingController from '@/actions/App/Http/Controllers/BookingController';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import MonitorReviewController from '@/actions/App/Http/Controllers/Monitoring/MonitorReviewController';
import AppointmentController from '@/actions/App/Http/Controllers/Monitoring/AppointmentController';
import RoomReservationController from '@/actions/App/Http/Controllers/RoomReservationController';
import SlotController from '@/actions/App/Http/Controllers/Monitoring/SlotController';
import ProfessorClassGroupController from '@/actions/App/Http/Controllers/Professor/ClassGroupController';
import RoomController from '@/actions/App/Http/Controllers/Admin/RoomController';
import { dashboard } from '@/routes';
import type { NavItem, NavSpace } from '@/types';

const overview: NavItem = { title: 'Visão geral', href: dashboard() };

const searchCourses: NavItem = {
    title: 'Buscar disciplinas',
    href: CourseController.index(),
};

const searchPeople: NavItem = {
    title: 'Buscar pessoas',
    href: PersonController.index(),
};

const myBookings: NavItem = {
    title: 'Meus agendamentos',
    href: BookingController.index(),
};

const mySlots: NavItem = {
    title: 'Meus horários',
    href: SlotController.index(),
};

const reserveRoom: NavItem = {
    title: 'Reservar sala',
    href: RoomReservationController.index(),
};

const myReviews: NavItem = {
    title: 'Minhas avaliações',
    href: MonitorReviewController.index(),
};

const myAppointments: NavItem = {
    title: 'Atendimentos',
    href: AppointmentController.index(),
};

const spaces = {
    admin: {
        groups: [
            {
                label: 'Espaço administrativo',
                items: [
                    overview,
                    searchCourses,
                    searchPeople,
                    myBookings,
                    { title: 'Usuários', href: UserController.index() },
                    {
                        title: 'Disciplinas',
                        href: AdminCourseController.index(),
                    },
                    { title: 'Turmas', href: ClassGroupController.index() },
                    { title: 'Salas', href: RoomController.index() },
                ],
            },
        ],
    },
    professor: {
        groups: [
            {
                label: 'Espaço do professor',
                items: [
                    searchCourses,
                    searchPeople,
                    myBookings,
                    reserveRoom,
                    {
                        title: 'Minhas turmas',
                        href: ProfessorClassGroupController.index(),
                    },
                ],
            },
        ],
    },
    student: {
        groups: [
            {
                label: 'Espaço do aluno',
                items: [overview, searchCourses, searchPeople, myBookings],
            },
        ],
    },
} satisfies Record<string, NavSpace>;

export function useNavSpace(): NavSpace {
    const {
        auth,
        canManageSlots,
        canReserveRooms,
        canViewMonitorReviews,
        canViewAppointments,
    } = usePage().props;
    const space = spaces[auth.user.role];

    if (
        !canManageSlots &&
        !canReserveRooms &&
        !canViewMonitorReviews &&
        !canViewAppointments
    ) {
        return space;
    }

    return {
        groups: [
            ...space.groups,
            {
                label: 'Espaço do monitor',
                items: [
                    ...(canReserveRooms ? [reserveRoom] : []),
                    ...(canManageSlots ? [mySlots] : []),
                    ...(canViewAppointments ? [myAppointments] : []),
                    ...(canViewMonitorReviews ? [myReviews] : []),
                ],
            },
        ],
    };
}
