import { Form } from '@inertiajs/react';
import RoomController from '@/actions/App/Http/Controllers/Admin/RoomController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { roomTypeLabels } from '@/lib/rooms';
import type { AdminRoom } from '@/types';

type Props = {
    open: boolean;
    room: AdminRoom | null;
    onClose: () => void;
};

const textFields = [
    { name: 'building', label: 'Prédio', placeholder: 'CIVT', type: 'text' },
    {
        name: 'name',
        label: 'Nome ou número',
        placeholder: 'A204',
        type: 'text',
    },
    { name: 'floor', label: 'Andar', placeholder: '2', type: 'number' },
    {
        name: 'capacity',
        label: 'Capacidade',
        placeholder: '40',
        type: 'number',
    },
] as const;

export function RoomFormDialog({ open, room, onClose }: Props) {
    const form =
        room === null
            ? RoomController.store.form()
            : RoomController.update.form.patch(room.id);

    return (
        <Dialog open={open} onOpenChange={(isOpen) => !isOpen && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto bg-card">
                <DialogTitle>
                    {room === null ? 'Nova sala' : 'Editar sala'}
                </DialogTitle>
                <DialogDescription>
                    Cadastre os dados usados em turmas e horários.
                </DialogDescription>

                <Form
                    key={room?.id ?? 'new'}
                    {...form}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onClose}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            {textFields.map(
                                ({ name, label, placeholder, type }) => (
                                    <div className="grid gap-2" key={name}>
                                        <Label htmlFor={name}>{label}</Label>
                                        <Input
                                            id={name}
                                            name={name}
                                            type={type}
                                            defaultValue={
                                                room
                                                    ? String(room[name])
                                                    : undefined
                                            }
                                            placeholder={placeholder}
                                            className="h-11"
                                            aria-invalid={Boolean(errors[name])}
                                            aria-describedby={
                                                errors[name]
                                                    ? `room-${name}-error`
                                                    : undefined
                                            }
                                            required
                                        />
                                        <InputError
                                            id={`room-${name}-error`}
                                            message={errors[name]}
                                        />
                                    </div>
                                ),
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="room-type">Tipo</Label>
                                <Select
                                    name="type"
                                    defaultValue={room?.type ?? 'classroom'}
                                >
                                    <SelectTrigger
                                        id="room-type"
                                        className="min-h-11 w-full"
                                        aria-invalid={errors.type !== undefined}
                                        aria-describedby={
                                            errors.type
                                                ? 'room-type-error'
                                                : undefined
                                        }
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {Object.entries(roomTypeLabels).map(
                                            ([value, label]) => (
                                                <SelectItem
                                                    key={value}
                                                    value={value}
                                                >
                                                    {label}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    id="room-type-error"
                                    message={errors.type}
                                />
                            </div>

                            <DialogFooter className="grid grid-cols-2 gap-2 sm:flex">
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="min-h-11"
                                    >
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="min-h-11"
                                >
                                    Salvar sala
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
