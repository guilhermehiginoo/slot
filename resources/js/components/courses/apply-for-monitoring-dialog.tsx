import { Form } from '@inertiajs/react';
import { useState } from 'react';
import MonitorApplicationController from '@/actions/App/Http/Controllers/MonitorApplicationController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type Props = {
    classGroupId: number;
    classGroupNumber: string;
};

export function ApplyForMonitoringDialog({
    classGroupId,
    classGroupNumber,
}: Props) {
    const [open, setOpen] = useState(false);
    const messageId = `application-message-${classGroupId}`;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button className="h-11 w-full">Quero ser monitor</Button>
            </DialogTrigger>
            <DialogContent className="bg-card">
                <DialogTitle>
                    Ser monitor da turma {classGroupNumber}
                </DialogTitle>
                <DialogDescription>
                    Os professores da turma avaliam a sua solicitação. Se ela
                    for aprovada, seu nome passa a aparecer como monitor para os
                    alunos da disciplina.
                </DialogDescription>

                <Form
                    {...MonitorApplicationController.store.form(classGroupId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor={messageId}>
                                    Mensagem (opcional)
                                </Label>
                                <Textarea
                                    id={messageId}
                                    name="message"
                                    rows={4}
                                    maxLength={500}
                                    placeholder="Conte por que você quer ser monitor desta turma."
                                    aria-invalid={Boolean(errors.message)}
                                    aria-describedby={
                                        errors.message
                                            ? `${messageId}-error`
                                            : undefined
                                    }
                                />
                                <InputError
                                    id={`${messageId}-error`}
                                    message={errors.message}
                                />
                                <InputError message={errors.application} />
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="outline" className="h-11">
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    className="h-11"
                                    disabled={processing}
                                >
                                    Enviar solicitação
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
