import { Form, Head, Link } from '@inertiajs/react';
import RoomReservationController from '@/actions/App/Http/Controllers/RoomReservationController';
import RoomScheduleController from '@/actions/App/Http/Controllers/RoomController';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AvailableRoom, Paginated, RoomSearchFilters } from '@/types';

type Props = {
    rooms: Paginated<AvailableRoom>;
    buildings: string[];
    filters: RoomSearchFilters;
};

export default function RoomReservationsIndex({
    rooms,
    buildings,
    filters,
}: Props) {
    const hasSearch =
        filters.starts_at !== null &&
        filters.ends_at !== null &&
        filters.capacity !== null;

    return (
        <>
            <Head title="Reservar sala" />
            <main className="flex flex-1 flex-col gap-6 p-4 md:px-11">
                <header className="space-y-1">
                    <h1 className="text-3xl font-bold tracking-tight">
                        Reservar sala
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Encontre uma sala livre para o período desejado.
                    </p>
                </header>

                <Form
                    {...RoomReservationController.index.form()}
                    options={{ preserveScroll: true, preserveState: true }}
                    className="grid gap-3 rounded-xl border bg-card p-4 md:grid-cols-2 lg:grid-cols-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid min-w-0 gap-2">
                                <Label htmlFor="starts_at">Início</Label>
                                <Input
                                    id="starts_at"
                                    name="starts_at"
                                    type="datetime-local"
                                    defaultValue={filters.starts_at ?? ''}
                                    aria-invalid={Boolean(errors.starts_at)}
                                    aria-describedby={
                                        errors.starts_at
                                            ? 'search-starts-error'
                                            : undefined
                                    }
                                    className="h-11 min-w-0"
                                    required
                                />
                                <InputError
                                    id="search-starts-error"
                                    message={errors.starts_at}
                                />
                            </div>
                            <div className="grid min-w-0 gap-2">
                                <Label htmlFor="ends_at">Fim</Label>
                                <Input
                                    id="ends_at"
                                    name="ends_at"
                                    type="datetime-local"
                                    defaultValue={filters.ends_at ?? ''}
                                    aria-invalid={Boolean(errors.ends_at)}
                                    aria-describedby={
                                        errors.ends_at
                                            ? 'search-ends-error'
                                            : undefined
                                    }
                                    className="h-11 min-w-0"
                                    required
                                />
                                <InputError
                                    id="search-ends-error"
                                    message={errors.ends_at}
                                />
                            </div>
                            <div className="grid min-w-0 gap-2">
                                <Label htmlFor="capacity">
                                    Capacidade mínima
                                </Label>
                                <Input
                                    id="capacity"
                                    name="capacity"
                                    type="number"
                                    min={1}
                                    defaultValue={filters.capacity ?? ''}
                                    aria-invalid={Boolean(errors.capacity)}
                                    aria-describedby={
                                        errors.capacity
                                            ? 'search-capacity-error'
                                            : undefined
                                    }
                                    className="h-11"
                                    required
                                />
                                <InputError
                                    id="search-capacity-error"
                                    message={errors.capacity}
                                />
                            </div>
                            <div className="grid min-w-0 gap-2">
                                <Label htmlFor="building">Prédio</Label>
                                <select
                                    id="building"
                                    name="building"
                                    defaultValue={filters.building ?? ''}
                                    aria-invalid={Boolean(errors.building)}
                                    aria-describedby={
                                        errors.building
                                            ? 'search-building-error'
                                            : undefined
                                    }
                                    className="h-11 rounded-md border bg-background pr-10 pl-3 text-sm"
                                >
                                    <option value="">Todos os prédios</option>
                                    {buildings.map((building) => (
                                        <option key={building} value={building}>
                                            {building}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    id="search-building-error"
                                    message={errors.building}
                                />
                            </div>
                            <Button
                                type="submit"
                                className="min-h-11 w-full md:col-span-2 lg:col-span-4"
                                disabled={processing}
                            >
                                Buscar salas livres
                            </Button>
                        </>
                    )}
                </Form>

                {rooms.total === 0 ? (
                    <div className="rounded-xl border bg-card p-6 text-center">
                        <h2 className="font-semibold">
                            {hasSearch
                                ? 'Nenhuma sala livre encontrada'
                                : 'Informe período e capacidade'}
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {hasSearch
                                ? 'Altere os filtros e tente novamente.'
                                : 'Escolha o início, o fim e a capacidade desejada para buscar.'}
                        </p>
                    </div>
                ) : (
                    <div className="grid gap-3">
                        <h2 className="font-semibold">
                            Salas disponíveis ({rooms.total})
                        </h2>
                        {rooms.data.map((room) => (
                            <article
                                key={room.id}
                                className="grid gap-4 rounded-xl border bg-card p-4 sm:grid-cols-[1fr_auto] sm:items-center"
                            >
                                <div className="min-w-0">
                                    <h3 className="font-semibold">
                                        {room.building} {room.name}
                                    </h3>
                                    <p className="text-sm text-muted-foreground">
                                        Andar {room.floor} · {room.capacity}{' '}
                                        lugares
                                    </p>
                                </div>
                                <div className="grid gap-2 sm:min-w-48">
                                    <Form
                                        {...RoomReservationController.store.form()}
                                        options={{
                                            preserveScroll: true,
                                            preserveState: true,
                                        }}
                                        className="grid gap-2"
                                    >
                                        {({ errors, processing }) => (
                                            <>
                                                <input
                                                    type="hidden"
                                                    name="room_id"
                                                    value={room.id}
                                                />
                                                <input
                                                    type="hidden"
                                                    name="starts_at"
                                                    value={
                                                        filters.starts_at ?? ''
                                                    }
                                                />
                                                <input
                                                    type="hidden"
                                                    name="ends_at"
                                                    value={
                                                        filters.ends_at ?? ''
                                                    }
                                                />
                                                <Input
                                                    name="purpose"
                                                    aria-invalid={Boolean(
                                                        errors.purpose,
                                                    )}
                                                    aria-describedby={
                                                        errors.purpose
                                                            ? `reserve-${room.id}-error`
                                                            : undefined
                                                    }
                                                    placeholder="Finalidade (opcional)"
                                                    aria-label={`Finalidade da reserva de ${room.building} ${room.name}`}
                                                    maxLength={255}
                                                    className="h-11"
                                                />
                                                <InputError
                                                    id={`reserve-${room.id}-error`}
                                                    message={
                                                        errors.starts_at ??
                                                        errors.ends_at ??
                                                        errors.room_id ??
                                                        errors.purpose
                                                    }
                                                />
                                                <Button
                                                    type="submit"
                                                    className="min-h-11 w-full"
                                                    aria-describedby={
                                                        Object.keys(errors)
                                                            .length
                                                            ? `reserve-${room.id}-error`
                                                            : undefined
                                                    }
                                                    disabled={processing}
                                                >
                                                    Reservar
                                                </Button>
                                            </>
                                        )}
                                    </Form>
                                    <Button
                                        asChild
                                        variant="outline"
                                        className="min-h-11 w-full"
                                    >
                                        <Link
                                            href={RoomScheduleController.show(
                                                room.id,
                                                filters.starts_at
                                                    ? {
                                                          query: {
                                                              week: filters.starts_at.slice(
                                                                  0,
                                                                  10,
                                                              ),
                                                          },
                                                      }
                                                    : undefined,
                                            )}
                                        >
                                            Ver agenda semanal
                                        </Link>
                                    </Button>
                                </div>
                            </article>
                        ))}
                        <Pagination page={rooms} label="salas" />
                    </div>
                )}
            </main>
        </>
    );
}

RoomReservationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Reservar sala',
            href: RoomReservationController.index(),
        },
    ],
};
