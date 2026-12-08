import { Link } from '@inertiajs/react';
import ConversationController from '@/actions/App/Http/Controllers/ConversationController';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { useInitials } from '@/hooks/use-initials';
import { formatConversationTime } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { ConversationSummary } from '@/types';

type Props = {
    conversations: ConversationSummary[];
    activeId?: number;
};

export function ConversationList({ conversations, activeId }: Props) {
    const getInitials = useInitials();

    return (
        <ul className="divide-y">
            {conversations.map((conversation) => {
                const isActive = conversation.id === activeId;
                const hasUnread = conversation.unread > 0 && !isActive;

                return (
                    <li key={conversation.id}>
                        <Link
                            href={ConversationController.show(conversation.id)}
                            preserveScroll={activeId !== undefined}
                            aria-current={isActive ? 'page' : undefined}
                            className={cn(
                                'relative flex min-h-18 items-center gap-3 px-4 py-3 transition-colors hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:outline-none',
                                hasUnread && 'bg-primary/5',
                                isActive &&
                                    'bg-primary/10 before:absolute before:inset-y-2 before:left-0 before:w-1 before:rounded-r-full before:bg-primary hover:bg-primary/10',
                            )}
                        >
                            <Avatar className="size-11 shrink-0">
                                <AvatarFallback className="bg-primary/10 font-semibold text-primary">
                                    {getInitials(conversation.participant)}
                                </AvatarFallback>
                            </Avatar>
                            <div className="min-w-0 flex-1">
                                <div className="flex items-baseline justify-between gap-3">
                                    <p
                                        className={cn(
                                            'truncate',
                                            hasUnread || isActive
                                                ? 'font-semibold'
                                                : 'font-medium',
                                        )}
                                    >
                                        {conversation.participant}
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
                                            conversation.preview === null &&
                                                'italic',
                                        )}
                                    >
                                        {conversation.preview === null
                                            ? 'Nenhuma mensagem ainda'
                                            : `${conversation.last_message_mine ? 'Você: ' : ''}${conversation.preview}`}
                                    </p>
                                    {hasUnread && (
                                        <Badge
                                            className="min-w-5 shrink-0 justify-center rounded-full px-1.5"
                                            aria-label={`Mensagens não lidas: ${conversation.unread}`}
                                        >
                                            {conversation.unread}
                                        </Badge>
                                    )}
                                </div>
                            </div>
                        </Link>
                    </li>
                );
            })}
        </ul>
    );
}
