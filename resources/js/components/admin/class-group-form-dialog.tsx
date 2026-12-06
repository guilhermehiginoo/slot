import { Form } from '@inertiajs/react';
import { useState } from 'react';
import ClassGroupController from '@/actions/App/Http/Controllers/Admin/ClassGroupController';
import { ProfessorPickerDialog } from '@/components/admin/professor-picker-dialog';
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
import type {
    AdminClassGroup,
    CourseOption,
    ProfessorOption,
    RoomOption,
} from '@/types';

const noRoom = 'none';

type Props = {
    open: boolean;
    classGroup: AdminClassGroup | null;
    courses: CourseOption[];
    professors: ProfessorOption[];
    rooms: RoomOption[];
    currentSemester: string;
    onClose: () => void;
};

export function ClassGroupFormDialog({
    open,
    classGroup,
    courses,
    professors,
    rooms,
    currentSemester,
    onClose,
}: Props) {
    const form =
        classGroup === null
            ? ClassGroupController.store.form()
            : ClassGroupController.update.form.patch(classGroup.id);

    const courseOptions =
        classGroup === null ||
        courses.some((course) => course.id === classGroup.course.id)
            ? courses
            : [classGroup.course, ...courses];

    const roomOptions =
        classGroup === null ||
        classGroup.room === null ||
        rooms.some((room) => room.id === classGroup.room?.id)
            ? rooms
            : [classGroup.room, ...rooms];

    return (
        <Dialog open={open} onOpenChange={(isOpen) => !isOpen && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto bg-card md:max-w-2xl">
                <DialogTitle>
                    {classGroup === null ? 'Nova turma' : 'Editar turma'}
                </DialogTitle>
                <DialogDescription>
                    Vincule a disciplina aos professores deste semestre.
                </DialogDescription>

                <Form
                    key={classGroup?.id ?? 'new'}
                    {...form}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onClose}
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <ClassGroupFields
                            classGroup={classGroup}
                            courses={courseOptions}
                            professors={professors}
                            rooms={roomOptions}
                            currentSemester={currentSemester}
                            errors={errors}
                            processing={processing}
                        />
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

type FieldsProps = {
    classGroup: AdminClassGroup | null;
    courses: CourseOption[];
    professors: ProfessorOption[];
    rooms: RoomOption[];
    currentSemester: string;
    errors: Record<string, string>;
    processing: boolean;
};

function ClassGroupFields({
    classGroup,
    courses,
    professors,
    rooms,
    currentSemester,
    errors,
    processing,
}: FieldsProps) {
    const [selectedProfessors, setSelectedProfessors] = useState<number[]>(
        classGroup?.professors.map((professor) => professor.id) ?? [],
    );
    const [selectedRoom, setSelectedRoom] = useState<string>(
        classGroup?.room ? classGroup.room.id.toString() : noRoom,
    );

    const professorsError =
        errors.professors ??
        Object.entries(errors).find(([field]) =>
            field.startsWith('professors.'),
        )?.[1];

    return (
        <>
            <div className="grid gap-6 md:grid-cols-2">
                <div className="grid grid-cols-1 content-start gap-2">
                    <Label htmlFor="course_id">Disciplina</Label>
                    <Select
                        name="course_id"
                        defaultValue={classGroup?.course.id.toString()}
                    >
                        <SelectTrigger
                            id="course_id"
                            className="h-11 w-full"
                            aria-invalid={errors.course_id !== undefined}
                            aria-describedby={
                                errors.course_id ? 'course_id-error' : undefined
                            }
                        >
                            <SelectValue placeholder="Selecione a disciplina" />
                        </SelectTrigger>
                        <SelectContent>
                            {courses.map((course) => (
                                <SelectItem
                                    key={course.id}
                                    value={course.id.toString()}
                                >
                                    {course.code} · {course.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError
                        id="course_id-error"
                        message={errors.course_id}
                    />
                </div>

                <div className="grid grid-cols-1 content-start gap-2">
                    <Label htmlFor="semester">Semestre</Label>
                    <Input
                        id="semester"
                        name="semester"
                        defaultValue={classGroup?.semester ?? currentSemester}
                        className="h-11"
                        required
                        aria-invalid={Boolean(errors.semester)}
                        aria-describedby={
                            errors.semester
                                ? 'semester-hint semester-error'
                                : 'semester-hint'
                        }
                    />
                    <p
                        id="semester-hint"
                        className="text-sm text-muted-foreground"
                    >
                        Formato: ano.1 ou ano.2
                    </p>
                    <InputError id="semester-error" message={errors.semester} />
                </div>

                <div className="grid grid-cols-1 content-start gap-2">
                    <Label htmlFor="number">Número da turma</Label>
                    <Input
                        id="number"
                        name="number"
                        defaultValue={classGroup?.number}
                        placeholder="Ex.: T01"
                        className="h-11"
                        required
                        aria-invalid={Boolean(errors.number)}
                        aria-describedby={
                            errors.number ? 'number-error' : undefined
                        }
                    />
                    <InputError id="number-error" message={errors.number} />
                </div>

                <div className="grid grid-cols-1 content-start gap-2">
                    <Label htmlFor="professors">Professores</Label>
                    <ProfessorPickerDialog
                        id="professors"
                        professors={professors}
                        selected={selectedProfessors}
                        invalid={professorsError !== undefined}
                        describedBy={
                            professorsError ? 'professors-error' : undefined
                        }
                        onApply={setSelectedProfessors}
                    />
                    {selectedProfessors.map((id) => (
                        <input
                            key={id}
                            type="hidden"
                            name="professors[]"
                            value={id}
                        />
                    ))}
                    <InputError
                        id="professors-error"
                        message={professorsError}
                    />
                </div>

                <div className="grid grid-cols-1 content-start gap-2">
                    <Label htmlFor="schedule">Código de horário</Label>
                    <Input
                        id="schedule"
                        name="schedule"
                        defaultValue={classGroup?.schedule}
                        placeholder="Ex.: 35M12"
                        className="h-11"
                        maxLength={50}
                        required
                        aria-invalid={Boolean(errors.schedule)}
                        aria-describedby={
                            errors.schedule
                                ? 'schedule-hint schedule-error'
                                : 'schedule-hint'
                        }
                    />
                    <p
                        id="schedule-hint"
                        className="text-sm text-muted-foreground"
                    >
                        Código exibido aos alunos.
                    </p>
                    <InputError id="schedule-error" message={errors.schedule} />
                </div>

                <div className="grid grid-cols-1 content-start gap-2">
                    <Label htmlFor="room_id">Sala (opcional)</Label>
                    <Select
                        value={selectedRoom}
                        onValueChange={setSelectedRoom}
                    >
                        <SelectTrigger
                            id="room_id"
                            className="min-h-11 w-full"
                            aria-invalid={errors.room_id !== undefined}
                            aria-describedby={
                                errors.room_id ? 'class-room-error' : undefined
                            }
                        >
                            <SelectValue placeholder="Selecione uma sala" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={noRoom}>
                                Sem sala definida
                            </SelectItem>
                            {rooms.map((room) => (
                                <SelectItem
                                    key={room.id}
                                    value={room.id.toString()}
                                >
                                    {room.building} · {room.name}
                                    {room.is_active === false
                                        ? ' (Inativa)'
                                        : ''}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <input
                        type="hidden"
                        name="room_id"
                        value={selectedRoom === noRoom ? '' : selectedRoom}
                    />
                    <InputError
                        id="class-room-error"
                        message={errors.room_id}
                    />
                </div>
            </div>

            <DialogFooter className="grid grid-cols-2 gap-2 sm:flex">
                <DialogClose asChild>
                    <Button type="button" variant="outline">
                        Cancelar
                    </Button>
                </DialogClose>
                <Button type="submit" disabled={processing}>
                    Salvar turma
                </Button>
            </DialogFooter>
        </>
    );
}
