import { Link } from '@inertiajs/react';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import { StudentProfileDialog } from '@/components/monitoring/student-profile-dialog';
import type { MonitorAppointment } from '@/types';

const dayFormat = new Intl.DateTimeFormat('pt-BR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'America/Fortaleza',
});

const timeFormat = new Intl.DateTimeFormat('pt-BR', {
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'America/Fortaleza',
});

export function AppointmentList({
    appointments,
}: {
    appointments: MonitorAppointment[];
}) {
    const days = new Map<string, MonitorAppointment[]>();

    for (const appointment of appointments) {
        const key = appointment.slot.starts_at.slice(0, 10);
        const group = days.get(key) ?? [];
        group.push(appointment);
        days.set(key, group);
    }

    return (
        <div className="min-w-0 space-y-6">
            {Array.from(days, ([day, entries]) => (
                <section key={day} aria-labelledby={`day-${day}`}>
                    <h2
                        id={`day-${day}`}
                        className="mb-3 text-base font-semibold first-letter:uppercase"
                    >
                        {dayFormat.format(new Date(entries[0].slot.starts_at))}
                    </h2>
                    <ul className="grid min-w-0 gap-3 lg:grid-cols-2">
                        {entries.map(({ id, student, subject, slot }) => (
                            <li
                                key={id}
                                className="min-w-0 space-y-4 rounded-xl border bg-card p-4"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0 flex-1 space-y-1">
                                        <p className="text-sm font-semibold text-primary">
                                            <time dateTime={slot.starts_at}>
                                                {timeFormat.format(
                                                    new Date(slot.starts_at),
                                                )}
                                            </time>
                                            {' – '}
                                            <time dateTime={slot.ends_at}>
                                                {timeFormat.format(
                                                    new Date(slot.ends_at),
                                                )}
                                            </time>
                                        </p>
                                        <h3 className="font-semibold wrap-anywhere">
                                            {student.name}
                                        </h3>
                                    </div>
                                    <StudentProfileDialog student={student} />
                                </div>
                                <div className="min-w-0 space-y-1 text-sm">
                                    <Link
                                        href={CourseController.show(
                                            slot.course.code,
                                        )}
                                        className="inline-flex min-h-11 max-w-full items-center font-medium wrap-anywhere hover:underline"
                                    >
                                        {slot.course.code} · Turma{' '}
                                        {slot.class_group}
                                    </Link>
                                    <p className="wrap-anywhere text-muted-foreground">
                                        {slot.course.name}
                                    </p>
                                    <p className="wrap-anywhere">
                                        {slot.location}
                                    </p>
                                </div>
                                <div className="min-w-0 border-t pt-3 text-sm">
                                    <p className="mb-1 font-medium">Assunto</p>
                                    <p className="wrap-anywhere whitespace-pre-wrap text-muted-foreground">
                                        {subject?.trim()
                                            ? subject
                                            : 'Assunto não informado'}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}
