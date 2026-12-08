import { Form } from '@inertiajs/react';
import { Star } from 'lucide-react';
import { useState } from 'react';
import ConversationMonitorReviewController from '@/actions/App/Http/Controllers/Monitoring/ConversationMonitorReviewController';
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
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { ReviewableClassGroup } from '@/types';

type Props = {
    conversationId: number;
    monitorName: string;
    classGroups: ReviewableClassGroup[];
};

const selectClassName =
    'h-11 w-full rounded-md border border-input bg-background pr-10 pl-3 text-sm';

export function ConversationReviewDialog({
    conversationId,
    monitorName,
    classGroups,
}: Props) {
    const [open, setOpen] = useState(false);
    const onlyClassGroup = classGroups.length === 1 ? classGroups[0] : null;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    variant="outline"
                    className="h-11 w-full gap-2 md:w-auto"
                >
                    <Star className="size-4" aria-hidden />
                    Avaliar monitor
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90dvh] overflow-y-auto bg-card">
                <DialogHeader>
                    <DialogTitle>Avaliar {monitorName}</DialogTitle>
                    <DialogDescription>
                        Conte como foi a ajuda que você recebeu pelo chat.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...ConversationMonitorReviewController.store.form(
                        conversationId,
                    )}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess
                    className="flex flex-col gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="conversation-review-class-group">
                                    Sobre qual turma foi a ajuda?
                                </Label>
                                <select
                                    id="conversation-review-class-group"
                                    name="class_group_id"
                                    defaultValue={onlyClassGroup?.id ?? ''}
                                    aria-invalid={Boolean(
                                        errors.class_group_id,
                                    )}
                                    aria-describedby={
                                        errors.class_group_id
                                            ? 'conversation-review-class-group-error'
                                            : undefined
                                    }
                                    required
                                    className={selectClassName}
                                >
                                    <option value="" disabled>
                                        Selecione a turma
                                    </option>
                                    {classGroups.map((classGroup) => (
                                        <option
                                            key={classGroup.id}
                                            value={classGroup.id}
                                        >
                                            {classGroup.code} ·{' '}
                                            {classGroup.number} —{' '}
                                            {classGroup.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    id="conversation-review-class-group-error"
                                    role="alert"
                                    message={errors.class_group_id}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="conversation-review-rating">
                                    Nota
                                </Label>
                                <select
                                    id="conversation-review-rating"
                                    name="rating"
                                    defaultValue=""
                                    aria-invalid={Boolean(errors.rating)}
                                    aria-describedby={
                                        errors.rating
                                            ? 'conversation-review-rating-error'
                                            : undefined
                                    }
                                    required
                                    className={selectClassName}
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
                                    id="conversation-review-rating-error"
                                    role="alert"
                                    message={errors.rating}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="conversation-review-comment">
                                    Comentário (opcional)
                                </Label>
                                <Textarea
                                    id="conversation-review-comment"
                                    name="comment"
                                    aria-invalid={Boolean(errors.comment)}
                                    aria-describedby={
                                        errors.comment
                                            ? 'conversation-review-comment-error'
                                            : undefined
                                    }
                                    maxLength={500}
                                    rows={4}
                                />
                                <InputError
                                    id="conversation-review-comment-error"
                                    role="alert"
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
                                        id="conversation-review-confirmation"
                                        name="confirm_anonymity"
                                        aria-invalid={Boolean(
                                            errors.confirm_anonymity,
                                        )}
                                        aria-describedby={
                                            errors.confirm_anonymity
                                                ? 'conversation-review-confirmation-error'
                                                : undefined
                                        }
                                        type="checkbox"
                                        value="yes"
                                        required
                                        className="mt-1 size-4 shrink-0 accent-primary"
                                    />
                                    <Label
                                        htmlFor="conversation-review-confirmation"
                                        className="text-sm leading-5"
                                    >
                                        Confirmo que desejo enviar esta
                                        avaliação.
                                    </Label>
                                </div>
                                <InputError
                                    id="conversation-review-confirmation-error"
                                    role="alert"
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
            </DialogContent>
        </Dialog>
    );
}
