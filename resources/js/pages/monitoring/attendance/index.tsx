import { Head, Link } from '@inertiajs/react';
import AppointmentController from '@/actions/App/Http/Controllers/Monitoring/AppointmentController';
import AttendanceController from '@/actions/App/Http/Controllers/Monitoring/AttendanceController';
import { EmptyState } from '@/components/empty-state';
import { AttendanceCard } from '@/components/monitoring/attendance-card';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import type { MonitorAttendance, Paginated } from '@/types';

export default function AttendanceIndex({
    appointments,
}: {
    appointments: Paginated<MonitorAttendance>;
}) {
    return (
        <>
            <Head title="Presenças" />
            <div className="flex min-w-0 flex-1 flex-col gap-6 p-4 md:px-11">
                <header className="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                    <div className="space-y-1">
                        <h1 className="text-3xl font-bold tracking-tight">
                            Presenças
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Registre o comparecimento nos atendimentos
                            encerrados. Horários no fuso de Natal.
                        </p>
                    </div>
                    <Button asChild variant="outline" className="min-h-11">
                        <Link href={AppointmentController.index()}>
                            Próximos atendimentos
                        </Link>
                    </Button>
                </header>
                {appointments.total > 0 ? (
                    <>
                        <ul className="grid min-w-0 gap-4">
                            {appointments.data.map((appointment) => (
                                <AttendanceCard
                                    key={appointment.id}
                                    appointment={appointment}
                                />
                            ))}
                        </ul>
                        <Pagination
                            page={appointments}
                            label="atendimentos encerrados"
                        />
                    </>
                ) : (
                    <EmptyState
                        title="Nenhum atendimento encerrado"
                        description="Após o término dos seus atendimentos, você poderá registrar a presença de cada aluno aqui."
                    />
                )}
            </div>
        </>
    );
}

AttendanceIndex.layout = {
    breadcrumbs: [{ title: 'Presenças', href: AttendanceController.index() }],
};
