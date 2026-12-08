import { Form } from '@inertiajs/react';
import MonitorReviewController from '@/actions/App/Http/Controllers/Monitoring/MonitorReviewController';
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
import type { StudentBooking } from '@/types';

type Props = {
    booking: StudentBooking | null;
    onClose: () => void;
};

export function MonitorReviewDialog({ booking, onClose }: Props) {
    return (
        <Dialog
            open={booking !== null}
            onOpenChange={(isOpen) => !isOpen && onClose()}
        >
            <DialogContent className="max-h-[90dvh] overflow-y-auto bg-card">
                <DialogHeader>
                    <DialogTitle>Avaliar monitor</DialogTitle>
                    {booking && (
                        <DialogDescription>
                            {booking.slot.course.name} · Turma{' '}
                            {booking.slot.class_group} · {booking.slot.monitor}{' '}
                            ·{' '}
                            {formatSlotPeriod(
                                booking.slot.starts_at,
                                booking.slot.ends_at,
                            )}
                        </DialogDescription>
                    )}
                </DialogHeader>

                {booking && (
                    <Form
                        key={booking.id}
                        {...MonitorReviewController.store.form(booking.id)}
                        options={{
                            preserveScroll: true,
                            preserveState: true,
                        }}
                        onSuccess={onClose}
                        className="flex flex-col gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="monitor-review-rating">
                                        Nota
                                    </Label>
                                    <select
                                        id="monitor-review-rating"
                                        name="rating"
                                        defaultValue=""
                                        required
                                        className="h-11 w-full rounded-md border border-input bg-background pr-10 pl-3 text-sm"
                                        aria-invalid={Boolean(errors.rating)}
                                        aria-describedby={
                                            errors.rating
                                                ? 'monitor-review-rating-error'
                                                : undefined
                                        }
                                    >
                                        <option value="" disabled>
                                            Selecione uma nota
                                        </option>
                                        {[1, 2, 3, 4, 5].map((rating) => (
                                            <option key={rating} value={rating}>
                                                {rating}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        id="monitor-review-rating-error"
                                        message={errors.rating}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="monitor-review-comment">
                                        Comentário (opcional)
                                    </Label>
                                    <Textarea
                                        id="monitor-review-comment"
                                        name="comment"
                                        maxLength={500}
                                        rows={4}
                                        aria-invalid={Boolean(errors.comment)}
                                        aria-describedby={
                                            errors.comment
                                                ? 'monitor-review-comment-error'
                                                : undefined
                                        }
                                    />
                                    <InputError
                                        id="monitor-review-comment-error"
                                        message={errors.comment}
                                    />
                                </div>

                                <div className="space-y-3 rounded-lg border bg-muted/40 p-3">
                                    <p className="text-sm font-medium">
                                        Esta avaliação é anônima e não pode ser
                                        editada nem apagada.
                                    </p>
                                    <div className="flex items-start gap-3">
                                        <input
                                            id="monitor-review-confirmation"
                                            name="confirm_anonymity"
                                            type="checkbox"
                                            value="yes"
                                            required
                                            className="mt-1 size-4 shrink-0 accent-primary"
                                            aria-invalid={Boolean(
                                                errors.confirm_anonymity,
                                            )}
                                            aria-describedby={
                                                errors.confirm_anonymity
                                                    ? 'monitor-review-confirmation-error'
                                                    : undefined
                                            }
                                        />
                                        <Label
                                            htmlFor="monitor-review-confirmation"
                                            className="text-sm leading-5"
                                        >
                                            Confirmo que desejo enviar esta
                                            avaliação.
                                        </Label>
                                    </div>
                                    <InputError
                                        id="monitor-review-confirmation-error"
                                        message={errors.confirm_anonymity}
                                    />
                                </div>

                                <DialogFooter className="gap-2">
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
                                        className="min-h-11"
                                        disabled={processing}
                                    >
                                        Enviar avaliação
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
