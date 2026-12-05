import { Form, Head, router, useForm, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import RoomActivationController from '@/actions/App/Http/Controllers/Admin/RoomActivationController';
import RoomController from '@/actions/App/Http/Controllers/Admin/RoomController';
import RoomImportController from '@/actions/App/Http/Controllers/Admin/RoomImportController';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
    const [previewed, setPreviewed] = useState(false);
    const [confirmChecked, setConfirmChecked] = useState(false);

    const { flash } = usePage();
    const importReport = flash.roomImport;

    const previewForm = useForm<{ csv: File | null }>({ csv: null });
    const confirmForm = useForm<{ csv: File | null; confirm: boolean }>({
        csv: null,
        confirm: false,
    });

    const handleFileChange = (file: File | null) => {
        setPreviewed(false);
        setConfirmChecked(false);
        previewForm.setData('csv', file);
        confirmForm.setData({ csv: file, confirm: false });
    };

    const handlePreview = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        previewForm.submit(RoomImportController.preview(), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => setPreviewed(true),
        });
    };

    const handleConfirm = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        confirmForm.submit(RoomImportController.confirm(), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setPreviewed(false);
                setConfirmChecked(false);
            },
        });
    };

    const applyFilters = (changed: Partial<Props['filters']>) => {
        const nextFilters = { ...filters, ...changed };
        const query: { building?: string; type?: string } = {};

        if (nextFilters.building) {
            query.building = nextFilters.building;
        }

        if (nextFilters.type) {
            query.type = nextFilters.type;
        }

        router.get(
            RoomController.index.url({ query }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const openForm = (room: AdminRoom | null) => {
        setEditing(room);
        setFormOpen(true);
    };

    const form =
        editing === null
            ? RoomController.store.form()
            : RoomController.update.form.patch(editing.id);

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
                        className="h-[46px] w-full gap-2 rounded-xl md:w-auto"
                        onClick={() => openForm(null)}
                    >
                        <Plus /> Nova sala
                    </Button>
                </div>

                <div className="grid gap-3 md:max-w-xl md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="building">Prédio</Label>
                        <select
                            id="building"
                            value={filters.building ?? ''}
                            onChange={(event) =>
                                applyFilters({ building: event.target.value })
                            }
                            className="h-11 rounded-md border bg-card px-3"
                        >
                            <option value="">Todos os prédios</option>
                            {buildings.map((building) => (
                                <option key={building} value={building}>
                                    {building}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="type">Tipo</Label>
                        <select
                            id="type"
                            value={filters.type ?? ''}
                            onChange={(event) =>
                                applyFilters({ type: event.target.value })
                            }
                            className="h-11 rounded-md border bg-card px-3"
                        >
                            <option value="">Todos os tipos</option>
                            <option value="classroom">Sala de aula</option>
                            <option value="lab">Laboratório</option>
                            <option value="study_room">Sala de estudo</option>
                            <option value="auditorium">Auditório</option>
                        </select>
                    </div>
                </div>

                <div className="flex flex-col gap-4 rounded-xl border bg-card p-4">
                    <form onSubmit={handlePreview} className="grid gap-3">
                        <Label htmlFor="csv-preview">
                            Importar levantamento (CSV)
                        </Label>
                        <div className="flex flex-col gap-3 md:flex-row md:items-center">
                            <Input
                                id="csv-preview"
                                name="csv"
                                type="file"
                                accept=".csv,text/csv"
                                onChange={(event) =>
                                    handleFileChange(
                                        event.target.files?.[0] ?? null,
                                    )
                                }
                                required
                                className="md:flex-1"
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                className="h-11 md:w-auto"
                                disabled={
                                    previewForm.processing ||
                                    previewForm.data.csv === null
                                }
                            >
                                Validar CSV
                            </Button>
                        </div>
                        <InputError
                            message={
                                previewForm.errors.csv ??
                                confirmForm.errors.csv ??
                                confirmForm.errors.confirm
                            }
                        />
                    </form>

                    {importReport && (
                        <div className="flex flex-col gap-3 rounded-lg border bg-muted/30 p-3 text-sm">
                            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                <div>
                                    <span className="text-muted-foreground">
                                        Novas:{' '}
                                    </span>
                                    <span className="font-semibold">
                                        {importReport.created}
                                    </span>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">
                                        Atualizações:{' '}
                                    </span>
                                    <span className="font-semibold">
                                        {importReport.updated}
                                    </span>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">
                                        Sem alteração:{' '}
                                    </span>
                                    <span className="font-semibold">
                                        {importReport.ignored}
                                    </span>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">
                                        Inválidas:{' '}
                                    </span>
                                    <span className="font-semibold">
                                        {importReport.invalid}
                                    </span>
                                </div>
                            </div>

                            {importReport.errors.length > 0 && (
                                <ul className="space-y-1 text-destructive">
                                    {importReport.errors.map((item, idx) => (
                                        <li key={`${item.line}-${idx}`}>
                                            Linha {item.line}: {item.reason}
                                        </li>
                                    ))}
                                </ul>
                            )}

                            {previewed && importReport.preview && (
                                <form
                                    onSubmit={handleConfirm}
                                    className="flex flex-col gap-3 border-t pt-3"
                                >
                                    {(importReport.valid ?? 0) === 0 ? (
                                        <p className="text-muted-foreground">
                                            Nenhuma linha válida para importar.
                                        </p>
                                    ) : (
                                        <>
                                            <div className="flex min-h-11 items-center gap-2">
                                                <Checkbox
                                                    id="confirm-import"
                                                    checked={confirmChecked}
                                                    onCheckedChange={(
                                                        checked,
                                                    ) => {
                                                        const next =
                                                            checked === true;
                                                        setConfirmChecked(next);
                                                        confirmForm.setData(
                                                            'confirm',
                                                            next,
                                                        );
                                                    }}
                                                />
                                                <Label htmlFor="confirm-import">
                                                    Confirmo a importação das
                                                    linhas válidas
                                                    {importReport.invalid > 0
                                                        ? ' (linhas inválidas serão ignoradas)'
                                                        : ''}
                                                </Label>
                                            </div>
                                            <Button
                                                type="submit"
                                                className="h-11 md:w-fit"
                                                disabled={
                                                    !confirmChecked ||
                                                    confirmForm.processing
                                                }
                                            >
                                                Confirmar importação
                                            </Button>
                                        </>
                                    )}
                                </form>
                            )}
                        </div>
                    )}
                </div>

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
                                        {room.building} {room.name}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Andar {room.floor} · {room.capacity}{' '}
                                        lugares
                                    </p>
                                    <p className="text-sm">
                                        {room.is_active ? 'Ativa' : 'Inativa'}
                                    </p>
                                </div>
                                <div className="flex flex-col gap-2 md:flex-row">
                                    <Button
                                        variant="outline"
                                        onClick={() => openForm(room)}
                                    >
                                        Editar
                                    </Button>
                                    {room.is_active ? (
                                        <Form
                                            {...RoomActivationController.destroy.form(
                                                room.id,
                                            )}
                                        >
                                            <Button
                                                variant="destructive"
                                                type="submit"
                                            >
                                                Desativar
                                            </Button>
                                        </Form>
                                    ) : (
                                        <Form
                                            {...RoomActivationController.store.form(
                                                room.id,
                                            )}
                                        >
                                            <Button type="submit">
                                                Reativar
                                            </Button>
                                        </Form>
                                    )}
                                </div>
                            </article>
                        ))}
                        <Pagination page={rooms} label="salas" />
                    </div>
                )}
            </div>

            <Dialog
                open={formOpen}
                onOpenChange={(open) => !open && setFormOpen(false)}
            >
                <DialogContent className="bg-card">
                    <DialogTitle>
                        {editing ? 'Editar sala' : 'Nova sala'}
                    </DialogTitle>
                    <DialogDescription>
                        Cadastre os dados usados em turmas e horários.
                    </DialogDescription>
                    <Form
                        key={editing?.id ?? 'new'}
                        {...form}
                        options={{ preserveScroll: true, preserveState: true }}
                        onSuccess={() => setFormOpen(false)}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                {[
                                    ['building', 'Prédio', 'CIVT'],
                                    ['name', 'Nome ou número', 'A204'],
                                    ['floor', 'Andar', '2'],
                                    ['capacity', 'Capacidade', '40'],
                                ].map(([name, label, placeholder]) => (
                                    <div className="grid gap-2" key={name}>
                                        <Label htmlFor={name}>{label}</Label>
                                        <Input
                                            id={name}
                                            name={name}
                                            type={
                                                name === 'floor' ||
                                                name === 'capacity'
                                                    ? 'number'
                                                    : 'text'
                                            }
                                            defaultValue={
                                                editing
                                                    ? String(
                                                          editing[
                                                              name as keyof AdminRoom
                                                          ] ?? '',
                                                      )
                                                    : undefined
                                            }
                                            placeholder={placeholder}
                                            required
                                        />
                                        <InputError
                                            message={
                                                errors[
                                                    name as keyof typeof errors
                                                ]
                                            }
                                        />
                                    </div>
                                ))}
                                <div className="grid gap-2">
                                    <Label htmlFor="type">Tipo</Label>
                                    <select
                                        id="type"
                                        name="type"
                                        defaultValue={
                                            editing?.type ?? 'classroom'
                                        }
                                        className="h-11 rounded-md border bg-card px-3"
                                    >
                                        <option value="classroom">
                                            Sala de aula
                                        </option>
                                        <option value="lab">Laboratório</option>
                                        <option value="study_room">
                                            Sala de estudo
                                        </option>
                                        <option value="auditorium">
                                            Auditório
                                        </option>
                                    </select>
                                    <InputError message={errors.type} />
                                </div>
                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button variant="outline">
                                            Cancelar
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        Salvar sala
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

RoomsIndex.layout = {
    breadcrumbs: [
        { title: 'Administração', href: RoomController.index() },
        { title: 'Salas', href: RoomController.index() },
    ],
};
