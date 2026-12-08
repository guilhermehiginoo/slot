import { Head, usePoll } from '@inertiajs/react';
import { MessagesSquare } from 'lucide-react';
import ConversationController from '@/actions/App/Http/Controllers/ConversationController';
import { InboxLayout } from '@/components/conversations/inbox-layout';
import type { ConversationSummary, Paginated } from '@/types';

export default function ConversationsIndex({
    conversations,
}: {
    conversations: Paginated<ConversationSummary>;
}) {
    usePoll(5000, { only: ['conversations', 'unreadMessages'] });

    return (
        <>
            <Head title="Mensagens" />
            <InboxLayout conversations={conversations}>
                <div className="flex flex-1 flex-col items-center justify-center gap-3 bg-muted/40 p-8 text-center">
                    <div className="flex size-14 items-center justify-center rounded-full bg-primary/10">
                        <MessagesSquare
                            className="size-7 text-primary"
                            aria-hidden
                        />
                    </div>
                    <p className="font-medium">Escolha uma conversa</p>
                    <p className="max-w-xs text-sm text-muted-foreground">
                        Selecione alguém na lista ao lado para ler e responder
                        as mensagens.
                    </p>
                </div>
            </InboxLayout>
        </>
    );
}

ConversationsIndex.layout = {
    breadcrumbs: [{ title: 'Mensagens', href: ConversationController.index() }],
};
