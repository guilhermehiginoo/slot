import { Form, Head, Link, usePage } from '@inertiajs/react';
import AdminClassGroupController from '@/actions/App/Http/Controllers/Admin/ClassGroupController';
import AdminCourseController from '@/actions/App/Http/Controllers/Admin/CourseController';
import RoomController from '@/actions/App/Http/Controllers/Admin/RoomController';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import BookingController from '@/actions/App/Http/Controllers/BookingController';
import ConversationController from '@/actions/App/Http/Controllers/ConversationController';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import AppointmentController from '@/actions/App/Http/Controllers/Monitoring/AppointmentController';
import ClassGroupController from '@/actions/App/Http/Controllers/Professor/ClassGroupController';
import { DashboardSection } from '@/components/dashboard/section';
import { Upcoming } from '@/components/dashboard/upcoming';
import type { UpcomingBooking } from '@/components/dashboard/upcoming';
import { InvitationList } from '@/components/monitoring/invitation-list';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import type { StudentInvitation } from '@/types';

type Props = {
    monitorInvitations: StudentInvitation[];
    upcomingBookings: UpcomingBooking[] | null;
    upcomingAppointments: UpcomingBooking[] | null;
    taughtClasses:
        | { id: number; number: string; course: string; pending: number }[]
        | null;
    adminTotals: {
        users: number;
        courses: number;
        classes: number;
        rooms: number;
    } | null;
};

export default function Dashboard({
    monitorInvitations,
    upcomingBookings,
    upcomingAppointments,
    taughtClasses,
    adminTotals,
}: Props) {
    const { unreadMessages, auth } = usePage().props;
    const firstName = auth.user.name.split(' ')[0];

    return (
        <>
            <Head title="Visão geral" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:px-11">
                <div>
                    <h1 className="text-3xl font-bold tracking-tight">
                        Visão geral
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Olá, {firstName}. Aqui está o que acontece no Slot hoje.
                    </p>
                </div>
                {monitorInvitations.length > 0 && (
                    <InvitationList invitations={monitorInvitations} />
                )}
                {upcomingBookings !== null && (
                    <>
                        <DashboardSection title="Buscar disciplinas">
                            <Form
                                {...CourseController.index.form()}
                                className="flex flex-col gap-2 sm:flex-row"
                            >
                                <Label
                                    htmlFor="dashboard-course-search"
                                    className="sr-only"
                                >
                                    Buscar por código ou nome
                                </Label>
                                <Input
                                    id="dashboard-course-search"
                                    name="search"
                                    placeholder="Código ou nome da disciplina"
                                    className="min-h-11"
                                />
                                <Button type="submit" className="min-h-11">
                                    Buscar
                                </Button>
                            </Form>
                        </DashboardSection>
                        <DashboardSection
                            title="Mensagens"
                            action={{
                                title: 'Abrir mensagens',
                                href: ConversationController.index(),
                            }}
                        >
                            <p className="text-sm text-muted-foreground">
                                {unreadMessages === 0
                                    ? 'Você não tem mensagens não lidas.'
                                    : unreadMessages === 1
                                      ? '1 mensagem não lida'
                                      : `${unreadMessages} mensagens não lidas`}
                            </p>
                        </DashboardSection>
                        <Upcoming
                            bookings={upcomingBookings}
                            title="Próximos agendamentos"
                            action={
                                upcomingBookings.length > 0
                                    ? {
                                          title: 'Meus agendamentos',
                                          href: BookingController.index(),
                                      }
                                    : {
                                          title: 'Buscar disciplinas',
                                          href: CourseController.index(),
                                      }
                            }
                            emptyMessage="Você ainda não tem agendamentos futuros."
                        />
                    </>
                )}
                {upcomingAppointments !== null && (
                    <Upcoming
                        bookings={upcomingAppointments}
                        title="Próximos atendimentos"
                        action={{
                            title: 'Ver atendimentos',
                            href: AppointmentController.index(),
                        }}
                        emptyMessage="Você ainda não tem atendimentos futuros."
                        grouped
                    />
                )}
                {taughtClasses !== null && (
                    <DashboardSection
                        title="Minhas turmas"
                        action={{
                            title: 'Ver turmas',
                            href: ClassGroupController.index(),
                        }}
                    >
                        {taughtClasses.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Nenhuma turma vinculada neste semestre.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {taughtClasses.map((group) => (
                                    <li key={group.id}>
                                        <Link
                                            href={ClassGroupController.show(
                                                group.id,
                                            )}
                                            className="flex min-h-11 flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2 hover:underline"
                                        >
                                            <span className="font-medium">
                                                {group.course} · Turma{' '}
                                                {group.number}
                                            </span>
                                            <span className="text-sm text-muted-foreground">
                                                {group.pending === 1
                                                    ? '1 solicitação pendente'
                                                    : `${group.pending} solicitações pendentes`}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </DashboardSection>
                )}
                {adminTotals !== null && (
                    <DashboardSection title="Cadastros">
                        <ul className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            {[
                                {
                                    label: 'Usuários',
                                    total: adminTotals.users,
                                    href: UserController.index(),
                                },
                                {
                                    label: 'Disciplinas',
                                    total: adminTotals.courses,
                                    href: AdminCourseController.index(),
                                },
                                {
                                    label: 'Turmas',
                                    total: adminTotals.classes,
                                    href: AdminClassGroupController.index(),
                                },
                                {
                                    label: 'Salas',
                                    total: adminTotals.rooms,
                                    href: RoomController.index(),
                                },
                            ].map(({ label, total, href }) => (
                                <li key={label}>
                                    <Link
                                        href={href}
                                        className="flex flex-col gap-1 rounded-lg border p-3 hover:bg-muted/50"
                                    >
                                        <span className="text-sm text-muted-foreground">
                                            {label}
                                        </span>
                                        <span className="text-2xl font-semibold tabular-nums">
                                            {total}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </DashboardSection>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Visão geral', href: dashboard() }],
};
