import { usePage } from '@inertiajs/react';
import ClassGroupController from '@/actions/App/Http/Controllers/Admin/ClassGroupController';
import AdminCourseController from '@/actions/App/Http/Controllers/Admin/CourseController';
import BookingController from '@/actions/App/Http/Controllers/BookingController';
import ConversationController from '@/actions/App/Http/Controllers/ConversationController';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import MonitorReviewController from '@/actions/App/Http/Controllers/Monitoring/MonitorReviewController';
import AppointmentController from '@/actions/App/Http/Controllers/Monitoring/AppointmentController';
import AttendanceController from '@/actions/App/Http/Controllers/Monitoring/AttendanceController';
import SlotController from '@/actions/App/Http/Controllers/Monitoring/SlotController';
import ProfessorClassGroupController from '@/actions/App/Http/Controllers/Professor/ClassGroupController';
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

const myReviews: NavItem = {
    title: 'Minhas avaliações',
    href: MonitorReviewController.index(),
};

const myAppointments: NavItem = {
    title: 'Atendimentos',
    href: AppointmentController.index(),
};

const myAttendance: NavItem = {
    title: 'Presenças',
    href: AttendanceController.index(),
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
        canViewMonitorReviews,
        canViewAppointments,
        unreadMessages,
    } = usePage().props;
    const messages: NavItem = {
        title: 'Mensagens',
        href: ConversationController.index(),
        unreadCount: unreadMessages,
    };
    const groups = spaces[auth.user.role].groups.map((group) => ({
        ...group,
        items: [...group.items, messages],
    }));

    if (!canManageSlots && !canViewMonitorReviews && !canViewAppointments) {
        return { groups };
    }

    return {
        groups: [
            ...groups,
            {
                label: 'Espaço do monitor',
                items: [
                    ...(canManageSlots ? [mySlots] : []),
                    ...(canViewAppointments
                        ? [myAppointments, myAttendance]
                        : []),
                    ...(canViewMonitorReviews ? [myReviews] : []),
                ],
            },
        ],
    };
}
