import { formatMessageTime } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { ConversationMessage } from '@/types';

export function MessageList({ messages }: { messages: ConversationMessage[] }) {
    return (
        <ol className="flex flex-col gap-3" aria-label="Mensagens">
            {messages.map((message) => (
                <li
                    key={message.id}
                    className={cn(
                        'flex max-w-[85%] flex-col gap-1 md:max-w-[70%]',
                        message.mine ? 'items-end self-end' : 'items-start',
                    )}
                >
                    <p
                        className={cn(
                            'rounded-2xl px-4 py-2 text-sm break-words whitespace-pre-wrap',
                            message.mine
                                ? 'rounded-br-sm bg-primary text-primary-foreground'
                                : 'rounded-bl-sm border bg-card',
                        )}
                    >
                        <span className="sr-only">
                            {message.mine ? 'Você: ' : 'Mensagem recebida: '}
                        </span>
                        {message.body}
                    </p>
                    <time
                        dateTime={message.sent_at}
                        className="px-1 text-xs text-muted-foreground"
                    >
                        {formatMessageTime(message.sent_at)}
                    </time>
                </li>
            ))}
        </ol>
    );
}
