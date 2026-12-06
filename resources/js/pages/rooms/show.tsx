import { Form, Head, Link, usePage } from '@inertiajs/react';
import RoomScheduleController from '@/actions/App/Http/Controllers/RoomController';
import RoomReservationController from '@/actions/App/Http/Controllers/RoomReservationController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import type { RoomSchedule, RoomScheduleReservation } from '@/types';

type Props = {
    room: RoomSchedule;
    week: {
        start: string;
        previous: string;
        next: string;
    };
    reservations: RoomScheduleReservation[];
};

function dayLabel(value: string) {
    const date = value.slice(0, 10);
    const label = new Intl.DateTimeFormat('pt-BR', {
        weekday: 'long',
        day: '2-digit',
        month: '2-digit',
        timeZone: 'UTC',
    }).format(new Date(`${date}T12:00:00Z`));

    return label.charAt(0).toUpperCase() + label.slice(1);
}

export default function RoomShow({ room, week, reservations }: Props) {
    const { canReserveRooms } = usePage().props;
    const weekLink = (date: string) =>
        RoomScheduleController.show(room.id, { query: { week: date } });

    return (
        <>
            <Head title={`Agenda · ${room.building} ${room.name}`} />
            <main className="flex flex-1 flex-col gap-6 p-4 md:px-11">
                <header className="grid gap-4 sm:grid-cols-[1fr_auto] sm:items-start">
                    <div className="space-y-1">
                        <h1 className="text-3xl font-bold tracking-tight">
                            {room.building} {room.name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Andar {room.floor} · {room.capacity} lugares
                        </p>
                        {!room.is_active && (
                            <p className="text-sm font-medium text-destructive">
                                Sala inativa
                            </p>
                        )}
                    </div>
                    {canReserveRooms && (
                        <Button asChild variant="outline" className="min-h-11">
                            <Link href={RoomReservationController.index()}>
                                Buscar salas livres
                            </Link>
                        </Button>
                    )}
                </header>

                <section className="grid gap-4">
                    <div className="grid gap-3 sm:grid-cols-[1fr_auto_1fr] sm:items-center">
                        <Button
                            asChild
                            variant="outline"
                            className="min-h-11 w-full"
                        >
                            <Link href={weekLink(week.previous)}>
                                Semana anterior
                            </Link>
                        </Button>
                        <div className="grid gap-2 text-center">
                            <h2 className="font-semibold">Agenda semanal</h2>
                            <p className="text-sm text-muted-foreground">
                                Semana de {dayLabel(week.start)}
                            </p>
                            <Button
                                asChild
                                variant="ghost"
                                className="min-h-11"
                            >
                                <Link
                                    href={RoomScheduleController.show(room.id)}
                                >
                                    Semana atual
                                </Link>
                            </Button>
                        </div>
                        <Button
                            asChild
                            variant="outline"
                            className="min-h-11 w-full"
                        >
                            <Link href={weekLink(week.next)}>
                                Próxima semana
                            </Link>
                        </Button>
                    </div>

                    {reservations.length === 0 ? (
                        <div className="rounded-xl border bg-card p-6 text-center">
                            <h3 className="font-semibold">
                                Nenhuma reserva nesta semana
                            </h3>
                        </div>
                    ) : (
                        <ul className="grid gap-3">
                            {reservations.map((reservation) => (
                                <li
                                    key={reservation.id}
                                    className="grid gap-3 rounded-xl border bg-card p-4 sm:grid-cols-[1fr_auto] sm:items-center"
                                >
                                    <div className="min-w-0">
                                        <p className="font-semibold">
                                            {dayLabel(reservation.starts_at)}
                                        </p>
                                        <p className="text-sm">
                                            {reservation.starts_at.slice(11)}–
                                            {reservation.ends_at.slice(11)}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            Responsável:{' '}
                                            {reservation.responsible}
                                        </p>
                                        {reservation.purpose && (
                                            <p className="text-sm text-muted-foreground">
                                                {reservation.purpose}
                                            </p>
                                        )}
                                        {reservation.is_owner &&
                                            reservation.has_active_slot && (
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    Cancele o horário de
                                                    monitoria vinculado para
                                                    liberar esta reserva.
                                                </p>
                                            )}
                                    </div>
                                    {reservation.can_cancel && (
                                        <Form
                                            {...RoomReservationController.destroy.form(
                                                reservation.id,
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            {({ errors, processing }) => (
                                                <div className="grid gap-2">
                                                    <InputError
                                                        message={
                                                            errors.roomReservation
                                                        }
                                                    />
                                                    <Button
                                                        type="submit"
                                                        variant="destructive"
                                                        className="min-h-11 w-full"
                                                        disabled={processing}
                                                    >
                                                        Cancelar reserva
                                                    </Button>
                                                </div>
                                            )}
                                        </Form>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </main>
        </>
    );
}
