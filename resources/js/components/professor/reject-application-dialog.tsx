import { Form } from '@inertiajs/react';
import { useState } from 'react';
import MonitorApplicationController from '@/actions/App/Http/Controllers/Professor/MonitorApplicationController';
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
import type { PendingApplication } from '@/types';

export function RejectApplicationDialog({
    application,
}: {
    application: PendingApplication;
}) {
    const [open, setOpen] = useState(false);
    const reasonId = `rejection-reason-${application.id}`;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm" className="h-11 w-full">
                    Recusar
                </Button>
            </DialogTrigger>
            <DialogContent className="bg-card">
                <DialogTitle>
                    Recusar a solicitação de {application.student.name}?
                </DialogTitle>
                <DialogDescription>
                    {application.student.name} verá a solicitação como recusada,
                    junto com o motivo.
                </DialogDescription>

                <Form
                    {...MonitorApplicationController.update.form(
                        application.id,
                    )}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <input
                                type="hidden"
                                name="status"
                                value="rejected"
                            />
                            <div className="grid gap-2">
                                <Label htmlFor={reasonId}>Motivo</Label>
                                <Textarea
                                    id={reasonId}
                                    name="rejection_reason"
                                    rows={4}
                                    maxLength={500}
                                    placeholder="Ex.: As vagas de monitoria desta turma já foram preenchidas."
                                    aria-invalid={Boolean(
                                        errors.rejection_reason,
                                    )}
                                    aria-describedby={
                                        errors.rejection_reason
                                            ? `${reasonId}-error`
                                            : undefined
                                    }
                                />
                                <InputError
                                    id={`${reasonId}-error`}
                                    message={errors.rejection_reason}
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
                                    variant="destructive"
                                    className="h-11"
                                    disabled={processing}
                                >
                                    Recusar solicitação
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
