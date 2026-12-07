import { Form } from '@inertiajs/react';
import CourseController from '@/actions/App/Http/Controllers/Admin/CourseController';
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
import { Textarea } from '@/components/ui/textarea';
import type { AdminCourse } from '@/types';

type Props = {
    open: boolean;
    course: AdminCourse | null;
    onClose: () => void;
};

export function CourseFormDialog({ open, course, onClose }: Props) {
    const form =
        course === null
            ? CourseController.store.form()
            : CourseController.update.form.patch(course.id);

    return (
        <Dialog open={open} onOpenChange={(isOpen) => !isOpen && onClose()}>
            <DialogContent className="bg-card">
                <DialogTitle>
                    {course === null ? 'Nova disciplina' : 'Editar disciplina'}
                </DialogTitle>
                <DialogDescription>
                    {course === null
                        ? 'Cadastre uma disciplina no catálogo acadêmico.'
                        : 'Atualize os dados da disciplina selecionada.'}
                </DialogDescription>

                <Form
                    key={course?.id ?? 'new'}
                    {...form}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onClose}
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="code">Código</Label>
                                <Input
                                    id="code"
                                    name="code"
                                    defaultValue={course?.code}
                                    placeholder="Ex.: IMD0030"
                                    required
                                    aria-invalid={Boolean(errors.code)}
                                    aria-describedby={
                                        errors.code
                                            ? 'code-hint code-error'
                                            : 'code-hint'
                                    }
                                />
                                <p
                                    id="code-hint"
                                    className="text-sm text-muted-foreground"
                                >
                                    Identificador oficial da disciplina no IMD.
                                </p>
                                <InputError
                                    id="code-error"
                                    message={errors.code}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Nome</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={course?.name}
                                    placeholder="Ex.: Linguagem de Programação I"
                                    required
                                    aria-invalid={Boolean(errors.name)}
                                    aria-describedby={
                                        errors.name ? 'name-error' : undefined
                                    }
                                />
                                <InputError
                                    id="name-error"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">
                                    Descrição (opcional)
                                </Label>
                                <Textarea
                                    id="description"
                                    name="description"
                                    defaultValue={course?.description ?? ''}
                                    placeholder="Do que a disciplina trata, em poucas linhas."
                                    maxLength={500}
                                    rows={4}
                                    aria-invalid={Boolean(errors.description)}
                                    aria-describedby={
                                        errors.description
                                            ? 'description-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="description-error"
                                    message={errors.description}
                                />
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="outline">Cancelar</Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    Salvar disciplina
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
