import { Head, Link, usePoll } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import ConversationController from '@/actions/App/Http/Controllers/ConversationController';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/hooks/use-initials';
import type { Paginated } from '@/types';

type ConversationSummary = {
    id: number;
    participant: string;
    preview: string | null;
    unread: number;
};

export default function ConversationsIndex({
    conversations,
}: {
    conversations: Paginated<ConversationSummary>;
}) {
    const getInitials = useInitials();
    usePoll(5000, { only: ['conversations', 'unreadMessages'] });

    return (
        <>
            <Head title="Mensagens" />
            <div className="flex w-full max-w-4xl min-w-0 flex-col gap-6 p-4 md:px-11">
                <h1 className="text-3xl font-bold tracking-tight">Mensagens</h1>
                {conversations.data.length === 0 ? (
                    <EmptyState
                        icon={<MessageCircle className="size-6 text-primary" />}
                        title="Nenhuma conversa nesta página"
                        description="Encontre um monitor ou professor para conversar."
                        action={
                            <Button asChild className="min-h-11">
                                <Link href={PersonController.index()}>
                                    Buscar pessoas
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <ul className="divide-y rounded-xl border bg-card">
                        {conversations.data.map((conversation) => (
                            <li key={conversation.id}>
                                <Link
                                    href={ConversationController.show(
                                        conversation.id,
                                    )}
                                    className="flex min-h-16 items-center gap-3 px-3 py-3 hover:bg-muted/50 sm:px-4"
                                >
                                    <Avatar className="size-10 shrink-0">
                                        <AvatarFallback>
                                            {getInitials(
                                                conversation.participant,
                                            )}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate font-medium">
                                            {conversation.participant}
                                        </p>
                                        <p className="truncate text-sm text-muted-foreground">
                                            {conversation.preview ??
                                                'Nenhuma mensagem ainda'}
                                        </p>
                                    </div>
                                    {conversation.unread > 0 && (
                                        <Badge
                                            className="shrink-0"
                                            aria-label={`Mensagens não lidas: ${conversation.unread}`}
                                        >
                                            {conversation.unread}
                                        </Badge>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <Pagination page={conversations} label="conversas" />
            </div>
        </>
    );
}

ConversationsIndex.layout = {
    breadcrumbs: [{ title: 'Mensagens', href: ConversationController.index() }],
};
