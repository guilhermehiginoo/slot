import { Form } from '@inertiajs/react';
import BookingController from '@/actions/App/Http/Controllers/BookingController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatSlotPeriod } from '@/lib/dates';
import type { AvailableSlot } from '@/types';

type Props = {
    slot: AvailableSlot | null;
    onClose: () => void;
};

export function BookSlotDialog({ slot, onClose }: Props) {
    return (
        <Dialog
            open={slot !== null}
            onOpenChange={(isOpen) => !isOpen && onClose()}
        >
            <DialogContent className="max-h-[90dvh] overflow-y-auto bg-card">
                <DialogHeader>
                    <DialogTitle>Agendar horário</DialogTitle>
                    {slot && (
                        <DialogDescription>
                            {formatSlotPeriod(slot.starts_at, slot.ends_at)} ·{' '}
                            {slot.monitor} (Turma {slot.class_group}) ·{' '}
                            {slot.location}
                        </DialogDescription>
                    )}
                </DialogHeader>

                {slot && (
                    <Form
                        key={slot.id}
                        {...BookingController.store.form(slot.id)}
                        options={{ preserveScroll: true, preserveState: true }}
                        onSuccess={onClose}
                        className="flex flex-col gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <InputError message={errors.slot} />

                                <div className="grid gap-2">
                                    <Label htmlFor="booking-subject">
                                        Assunto (opcional)
                                    </Label>
                                    <Textarea
                                        id="booking-subject"
                                        name="subject"
                                        placeholder="Ex.: Ponteiros em C ou dúvidas da lista"
                                        maxLength={500}
                                        rows={4}
                                        aria-invalid={Boolean(errors.subject)}
                                        aria-describedby={
                                            errors.subject
                                                ? 'booking-subject-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="booking-subject-error"
                                        message={errors.subject}
                                    />
                                </div>

                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="h-11"
                                        >
                                            Cancelar
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        type="submit"
                                        className="h-11"
                                        disabled={processing}
                                    >
                                        Confirmar agendamento
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}
