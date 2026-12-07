import { Form } from '@inertiajs/react';
import { SendHorizontal } from 'lucide-react';
import type { KeyboardEvent } from 'react';
import MessageController from '@/actions/App/Http/Controllers/MessageController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

function submitOnEnter(event: KeyboardEvent<HTMLTextAreaElement>) {
    const hasPhysicalKeyboard = window.matchMedia('(pointer: fine)').matches;

    if (
        event.key === 'Enter' &&
        !event.shiftKey &&
        !event.nativeEvent.isComposing &&
        hasPhysicalKeyboard
    ) {
        event.preventDefault();
        event.currentTarget.form?.requestSubmit();
    }
}

export function MessageForm({ conversationId }: { conversationId: number }) {
    return (
        <Form
            {...MessageController.store.form(conversationId)}
            options={{ preserveScroll: true }}
            resetOnSuccess
            className="flex flex-col gap-1.5"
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
                            rows={1}
                            maxLength={2000}
                            required
                            enterKeyHint="send"
                            placeholder="Escreva sua mensagem"
                            onKeyDown={submitOnEnter}
                            className="max-h-40 min-h-11 resize-none rounded-xl bg-card py-2.5"
                            aria-invalid={Boolean(errors.body)}
                            aria-describedby={
                                errors.body ? 'body-error' : undefined
                            }
                        />
                        <Button
                            type="submit"
                            aria-label="Enviar"
                            className="size-11 shrink-0 rounded-xl transition-transform active:scale-[0.97] md:w-auto md:px-4"
                            disabled={processing}
                        >
                            <SendHorizontal aria-hidden />
                            <span className="hidden md:inline">Enviar</span>
                        </Button>
                    </div>
                    <InputError id="body-error" message={errors.body} />
                </>
            )}
        </Form>
    );
}
