import { Form } from '@inertiajs/react';
import MessageController from '@/actions/App/Http/Controllers/MessageController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

export function MessageForm({ conversationId }: { conversationId: number }) {
    return (
        <Form
            {...MessageController.store.form(conversationId)}
            options={{ preserveScroll: true }}
            resetOnSuccess
            className="flex flex-col gap-2"
        >
            {({ processing, errors }) => (
                <>
                    <Label htmlFor="body" className="sr-only">
                        Mensagem
                    </Label>
                    <div className="flex items-end gap-2">
                        <Textarea
                            id="body"
                            name="body"
                            rows={2}
                            maxLength={2000}
                            required
                            placeholder="Escreva sua mensagem"
                            aria-invalid={errors.body ? true : undefined}
                            className="max-h-48 bg-card"
                        />
                        <Button
                            type="submit"
                            className="min-h-11 shrink-0"
                            disabled={processing}
                        >
                            Enviar
                        </Button>
                    </div>
                    <InputError message={errors.body} />
                </>
            )}
        </Form>
    );
}
