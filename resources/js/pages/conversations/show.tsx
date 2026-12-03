import { Head, Link } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import { MessageForm } from '@/components/conversations/message-form';
import { MessageList } from '@/components/conversations/message-list';
import { EmptyState } from '@/components/empty-state';
import type {
    ConversationMessage,
    ConversationParticipant,
    Paginated,
} from '@/types';

type Props = {
    conversation: { id: number };
    participant: ConversationParticipant;
    messages: Paginated<ConversationMessage>;
};

export default function ConversationShow({
    conversation,
    participant,
    messages,
}: Props) {
    return (
        <>
            <Head title={`Conversa com ${participant.name}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:px-11">
                <header className="space-y-1">
                    <p className="text-sm text-muted-foreground">
                        Conversa com
                    </p>
                    <h1 className="text-2xl font-bold tracking-tight break-words md:text-3xl">
                        {participant.profile_visible ? (
                            <Link
                                href={PersonController.show(participant.id)}
                                className="underline-offset-4 hover:underline"
                            >
                                {participant.name}
                            </Link>
                        ) : (
                            participant.name
                        )}
                    </h1>
                </header>

                <section className="flex max-w-3xl flex-col gap-4">
                    {messages.next_page_url && (
                        <Link
                            href={messages.next_page_url}
                            preserveScroll
                            className="inline-flex min-h-11 items-center self-center text-sm font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Mensagens anteriores
                        </Link>
                    )}

                    {messages.total === 0 ? (
                        <EmptyState
                            icon={
                                <MessageCircle className="size-6 text-primary" />
                            }
                            title="Nenhuma mensagem ainda"
                            description={`Escreva abaixo para começar a conversa com ${participant.name}.`}
                        />
                    ) : (
                        <MessageList messages={messages.data} />
                    )}

                    {messages.prev_page_url && (
                        <Link
                            href={messages.prev_page_url}
                            className="inline-flex min-h-11 items-center self-center text-sm font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Mensagens mais recentes
                        </Link>
                    )}

                    <MessageForm conversationId={conversation.id} />
                </section>
            </div>
        </>
    );
}

ConversationShow.layout = {
    breadcrumbs: [{ title: 'Buscar pessoas', href: PersonController.index() }],
};
