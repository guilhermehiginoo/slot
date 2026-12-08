import { Form } from '@inertiajs/react';
import { MoreHorizontal, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import MessageController from '@/actions/App/Http/Controllers/MessageController';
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
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type Props = {
    conversationId: number;
    messageId: number;
    onEdit: () => void;
};

export function MessageActions({ conversationId, messageId, onEdit }: Props) {
    const [confirmingDelete, setConfirmingDelete] = useState(false);

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Opções da mensagem"
                        className="size-11 shrink-0 text-muted-foreground data-[state=open]:opacity-100 md:size-8 md:opacity-0 md:group-focus-within:opacity-100 md:group-hover:opacity-100"
                    >
                        <MoreHorizontal aria-hidden />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem onSelect={onEdit}>
                        <Pencil aria-hidden />
                        Editar
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        variant="destructive"
                        onSelect={() => setConfirmingDelete(true)}
                    >
                        <Trash2 aria-hidden />
                        Apagar
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <Dialog open={confirmingDelete} onOpenChange={setConfirmingDelete}>
                <DialogContent className="bg-card">
                    <DialogHeader>
                        <DialogTitle>Apagar mensagem?</DialogTitle>
                        <DialogDescription>
                            Os dois lados verão "Mensagem apagada" no lugar
                            dela. Isso não pode ser desfeito.
                        </DialogDescription>
                    </DialogHeader>
                    <Form
                        {...MessageController.destroy.form([
                            conversationId,
                            messageId,
                        ])}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setConfirmingDelete(false)}
                    >
                        {({ processing }) => (
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="min-h-11"
                                    >
                                        Voltar
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    className="min-h-11"
                                    disabled={processing}
                                >
                                    Apagar
                                </Button>
                            </DialogFooter>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}
