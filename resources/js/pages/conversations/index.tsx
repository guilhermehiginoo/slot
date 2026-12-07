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
import { formatConversationTime } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

type ConversationSummary = {
    id: number;
    participant: string;
    preview: string | null;
    unread: number;
    last_message_mine: boolean;
    last_message_at: string | null;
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
            <div className="w-full px-4 py-4 md:px-11 md:py-8">
                <div className="mx-auto flex w-full max-w-3xl min-w-0 flex-col gap-6">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">
                            Mensagens
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Suas conversas com monitores, professores e alunos.
                        </p>
                    </div>
                    {conversations.data.length === 0 ? (
                        <EmptyState
                            icon={
                                <MessageCircle className="size-6 text-primary" />
                            }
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
                        <ul className="divide-y overflow-hidden rounded-xl border bg-card">
                            {conversations.data.map((conversation) => {
                                const hasUnread = conversation.unread > 0;

                                return (
                                    <li key={conversation.id}>
                                        <Link
                                            href={ConversationController.show(
                                                conversation.id,
                                            )}
                                            className={cn(
                                                'flex min-h-18 items-center gap-3 px-3 py-3 transition-colors hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:outline-none sm:px-4',
                                                hasUnread && 'bg-primary/5',
                                            )}
                                        >
                                            <Avatar className="size-11 shrink-0">
                                                <AvatarFallback className="bg-primary/10 font-semibold text-primary">
                                                    {getInitials(
                                                        conversation.participant,
                                                    )}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-baseline justify-between gap-3">
                                                    <p
                                                        className={cn(
                                                            'truncate',
                                                            hasUnread
                                                                ? 'font-semibold'
                                                                : 'font-medium',
                                                        )}
                                                    >
                                                        {
                                                            conversation.participant
                                                        }
                                                    </p>
                                                    {conversation.last_message_at && (
                                                        <time
                                                            dateTime={
                                                                conversation.last_message_at
                                                            }
                                                            className={cn(
                                                                'shrink-0 text-xs',
                                                                hasUnread
                                                                    ? 'font-semibold text-primary'
                                                                    : 'text-muted-foreground',
                                                            )}
                                                        >
                                                            {formatConversationTime(
                                                                conversation.last_message_at,
                                                            )}
                                                        </time>
                                                    )}
                                                </div>
                                                <div className="mt-0.5 flex items-center justify-between gap-3">
                                                    <p
                                                        className={cn(
                                                            'truncate text-sm',
                                                            hasUnread
                                                                ? 'text-foreground'
                                                                : 'text-muted-foreground',
                                                            conversation.preview ===
                                                                null &&
                                                                'italic',
                                                        )}
                                                    >
                                                        {conversation.preview ===
                                                        null
                                                            ? 'Nenhuma mensagem ainda'
                                                            : `${conversation.last_message_mine ? 'Você: ' : ''}${conversation.preview}`}
                                                    </p>
                                                    {hasUnread && (
                                                        <Badge
                                                            className="min-w-5 shrink-0 justify-center rounded-full px-1.5"
                                                            aria-label={`Mensagens não lidas: ${conversation.unread}`}
                                                        >
                                                            {
                                                                conversation.unread
                                                            }
                                                        </Badge>
                                                    )}
                                                </div>
                                            </div>
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                    <Pagination page={conversations} label="conversas" />
                </div>
            </div>
        </>
    );
}

ConversationsIndex.layout = {
    breadcrumbs: [{ title: 'Mensagens', href: ConversationController.index() }],
};
