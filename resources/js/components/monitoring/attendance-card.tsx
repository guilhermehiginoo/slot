import { Link } from '@inertiajs/react';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import { AttendanceForm } from '@/components/monitoring/attendance-form';
import { StudentProfileDialog } from '@/components/monitoring/student-profile-dialog';
import { Badge } from '@/components/ui/badge';
import { formatSlotPeriod } from '@/lib/dates';
import type { MonitorAttendance } from '@/types';

const statusLabels = {
    confirmed: 'Pendente',
    attended: 'Atendido',
    no_show: 'Faltou',
};

export function AttendanceCard({
    appointment,
}: {
    appointment: MonitorAttendance;
}) {
    return (
        <li className="min-w-0 space-y-4 rounded-xl border bg-card p-4 wrap-anywhere">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0 space-y-1">
                    <h2 className="text-lg font-semibold">
                        {appointment.student.name}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {formatSlotPeriod(
                            appointment.slot.starts_at,
                            appointment.slot.ends_at,
                        )}
                    </p>
                    <Link
                        href={CourseController.show(
                            appointment.slot.course.code,
                        )}
                        className="text-sm font-medium underline underline-offset-4"
                    >
                        {appointment.slot.course.code} · Turma{' '}
                        {appointment.slot.class_group}
                    </Link>
                    <p className="text-sm">
                        {appointment.slot.course.name} ·{' '}
                        {appointment.slot.location}
                    </p>
                </div>
                <Badge variant="secondary">
                    {statusLabels[appointment.status]}
                </Badge>
            </div>
            <div className="space-y-1 text-sm">
                <p className="font-medium">Assunto</p>
                <p>{appointment.subject || 'Assunto não informado'}</p>
            </div>
            <StudentProfileDialog student={appointment.student} />
            <AttendanceForm appointment={appointment} />
        </li>
    );
}
