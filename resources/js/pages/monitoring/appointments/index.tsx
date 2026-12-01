import { Head } from '@inertiajs/react';
import AppointmentController from '@/actions/App/Http/Controllers/Monitoring/AppointmentController';
import { EmptyState } from '@/components/empty-state';
import { AppointmentList } from '@/components/monitoring/appointment-list';
import { Pagination } from '@/components/pagination';
import type { MonitorAppointment, Paginated } from '@/types';

export default function AppointmentsIndex({
    appointments,
}: {
    appointments: Paginated<MonitorAppointment>;
}) {
    return (
        <>
            <Head title="Atendimentos" />
            <div className="flex min-w-0 flex-1 flex-col gap-6 p-4 md:px-11">
                <header className="space-y-1">
                    <h1 className="text-3xl font-bold tracking-tight">
                        Atendimentos
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Veja quem agendou seus próximos horários e prepare-se
                        para ajudar. Horários no fuso de Natal.
                    </p>
                </header>
                {appointments.total > 0 ? (
                    <div className="flex min-w-0 flex-col gap-6">
                        <AppointmentList appointments={appointments.data} />
                        <Pagination page={appointments} label="atendimentos" />
                    </div>
                ) : (
                    <EmptyState
                        title="Nenhum próximo atendimento"
                        description="Quando alguém agendar um dos seus horários, o atendimento aparecerá aqui."
                    />
                )}
            </div>
        </>
    );
}

AppointmentsIndex.layout = {
    breadcrumbs: [
        { title: 'Atendimentos', href: AppointmentController.index() },
    ],
};
