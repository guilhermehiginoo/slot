import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import RoomActivationController from '@/actions/App/Http/Controllers/Admin/RoomActivationController';
import RoomController from '@/actions/App/Http/Controllers/Admin/RoomController';
import RoomScheduleController from '@/actions/App/Http/Controllers/RoomController';
import { RoomFilters } from '@/components/admin/room-filters';
import { RoomFormDialog } from '@/components/admin/room-form-dialog';
import { RoomImport } from '@/components/admin/room-import';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { roomTypeLabels } from '@/lib/rooms';
import type { AdminRoom, Paginated } from '@/types';

type Props = {
    rooms: Paginated<AdminRoom>;
    filters: {
        building: string | null;
        type: string | null;
    };
    buildings: string[];
};

export default function RoomsIndex({ rooms, filters, buildings }: Props) {
    const [editing, setEditing] = useState<AdminRoom | null>(null);
    const [formOpen, setFormOpen] = useState(false);

    const openForm = (room: AdminRoom | null) => {
        setEditing(room);
        setFormOpen(true);
    };

    return (
        <>
            <Head title="Salas" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:px-11">
                <div className="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                    <header className="space-y-1">
                        <h1 className="text-3xl font-bold tracking-tight">
                            Salas
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Gerencie o catálogo de salas do IMD.
                        </p>
                    </header>
                    <Button
                        className="h-[46px] min-h-11 w-full gap-2 rounded-xl md:w-auto"
                        onClick={() => openForm(null)}
                    >
                        <Plus /> Nova sala
                    </Button>
                </div>

                <RoomFilters filters={filters} buildings={buildings} />

                <RoomImport />

                {rooms.total === 0 ? (
                    <div className="rounded-xl border bg-card p-6 text-center">
                        <h2 className="font-semibold">
                            Nenhuma sala encontrada
                        </h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Ajuste os filtros ou cadastre uma sala.
                        </p>
                    </div>
                ) : (
                    <div className="flex flex-col gap-3 md:overflow-hidden md:rounded-xl md:border md:bg-card">
                        {rooms.data.map((room) => (
                            <article
                                key={room.id}
                                className="flex flex-col gap-3 rounded-xl border bg-card p-4 md:flex-row md:items-center md:justify-between md:border-0 md:border-b md:last:border-b-0"
                            >
                                <div>
                                    <p className="font-semibold">
                                        <Link
                                            href={RoomScheduleController.show(
                                                room.id,
                                            )}
                                            className="hover:underline"
                                        >
                                            {room.building} {room.name}
                                        </Link>
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {roomTypeLabels[room.type]} · Andar{' '}
                                        {room.floor} · {room.capacity} lugares
                                    </p>
                                    <p className="text-sm">
                                        {room.is_active ? 'Ativa' : 'Inativa'}
                                    </p>
                                </div>
                                <div className="flex flex-col gap-2 md:flex-row">
                                    <Button
                                        variant="outline"
                                        className="min-h-11"
                                        onClick={() => openForm(room)}
                                    >
                                        Editar
                                    </Button>
                                    {room.is_active ? (
                                        <Form
                                            {...RoomActivationController.destroy.form(
                                                room.id,
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            <Button
                                                variant="outline"
                                                type="submit"
                                                className="min-h-11 w-full text-destructive hover:bg-destructive/10 hover:text-destructive md:w-auto"
                                            >
                                                Desativar
                                            </Button>
                                        </Form>
                                    ) : (
                                        <Form
                                            {...RoomActivationController.store.form(
                                                room.id,
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            <Button
                                                type="submit"
                                                className="min-h-11 w-full md:w-auto"
                                            >
                                                Reativar
                                            </Button>
                                        </Form>
                                    )}
                                </div>
                            </article>
                        ))}
                        <div className="md:px-4 md:py-3">
                            <Pagination page={rooms} label="salas" />
                        </div>
                    </div>
                )}
            </div>

            <RoomFormDialog
                open={formOpen}
                room={editing}
                onClose={() => setFormOpen(false)}
            />
        </>
    );
}

RoomsIndex.layout = {
    breadcrumbs: [
        { title: 'Administração', href: RoomController.index() },
        { title: 'Salas', href: RoomController.index() },
    ],
};
