import { Form } from '@inertiajs/react';
import MessageController from '@/actions/App/Http/Controllers/MessageController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { ConversationMessage } from '@/types';

type Props = {
    conversationId: number;
    message: ConversationMessage;
    onDone: () => void;
};

export function MessageEditForm({ conversationId, message, onDone }: Props) {
    const fieldId = `edit-message-${message.id}`;

    return (
        <Form
            {...MessageController.update.form([conversationId, message.id])}
            errorBag={`editMessage${message.id}`}
            options={{ preserveScroll: true }}
            onSuccess={onDone}
            className="flex w-full min-w-64 flex-col gap-2"
        >
            {({ processing, errors }) => (
                <>
                    <Label htmlFor={fieldId} className="sr-only">
                        Editar mensagem
                    </Label>
                    <Textarea
                        id={fieldId}
                        name="body"
                        defaultValue={message.body ?? ''}
                        maxLength={2000}
                        required
                        autoFocus
                        onKeyDown={(event) => {
                            if (event.key === 'Escape') {
                                onDone();
                            }
                        }}
                        className="min-h-20 rounded-xl bg-card"
                        aria-invalid={Boolean(errors.body)}
                        aria-describedby={
                            errors.body ? `${fieldId}-error` : undefined
                        }
                    />
                    <InputError id={`${fieldId}-error`} message={errors.body} />
                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            className="min-h-11"
                            onClick={onDone}
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            className="min-h-11"
                            disabled={processing}
                        >
                            Salvar
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
