import { Fragment } from 'react';
import {
    formatMessageClock,
    formatMessageDay,
    messageDayKey,
} from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { ConversationMessage } from '@/types';

const groupWindowMs = 5 * 60 * 1000;

function continues(
    previous: ConversationMessage | undefined,
    message: ConversationMessage | undefined,
): boolean {
    return (
        previous !== undefined &&
        message !== undefined &&
        previous.mine === message.mine &&
        messageDayKey(previous.sent_at) === messageDayKey(message.sent_at) &&
        Date.parse(message.sent_at) - Date.parse(previous.sent_at) <=
            groupWindowMs
    );
}

export function MessageList({ messages }: { messages: ConversationMessage[] }) {
    return (
        <ol className="flex flex-col" aria-label="Mensagens">
            {messages.map((message, index) => {
                const previous = messages[index - 1];
                const next = messages[index + 1];
                const startsDay =
                    previous === undefined ||
                    messageDayKey(previous.sent_at) !==
                        messageDayKey(message.sent_at);
                const joinsPrevious = continues(previous, message);
                const joinsNext = continues(message, next);

                return (
                    <Fragment key={message.id}>
                        {startsDay && (
                            <li
                                className={cn(
                                    'flex justify-center',
                                    index > 0 ? 'mt-6 mb-4' : 'mb-4',
                                )}
                            >
                                <span className="rounded-full border bg-background px-3 py-1 text-xs font-medium text-muted-foreground shadow-xs first-letter:uppercase">
                                    {formatMessageDay(message.sent_at)}
                                </span>
                            </li>
                        )}
                        <li
                            className={cn(
                                'flex max-w-[85%] flex-col gap-1 md:max-w-[70%]',
                                message.mine
                                    ? 'items-end self-end'
                                    : 'items-start',
                                !startsDay &&
                                    (joinsPrevious ? 'mt-0.5' : 'mt-4'),
                            )}
                        >
                            <p
                                className={cn(
                                    'rounded-2xl px-4 py-2.5 text-sm leading-relaxed break-words whitespace-pre-wrap shadow-xs',
                                    message.mine
                                        ? 'bg-primary text-primary-foreground'
                                        : 'border bg-card text-card-foreground',
                                    message.mine
                                        ? joinsNext
                                            ? 'rounded-r-md'
                                            : 'rounded-br-sm'
                                        : joinsNext
                                          ? 'rounded-l-md'
                                          : 'rounded-bl-sm',
                                    message.mine
                                        ? joinsPrevious && 'rounded-tr-md'
                                        : joinsPrevious && 'rounded-tl-md',
                                )}
                            >
                                <span className="sr-only">
                                    {message.mine
                                        ? 'Você: '
                                        : 'Mensagem recebida: '}
                                </span>
                                {message.body}
                            </p>
                            <time
                                dateTime={message.sent_at}
                                className={cn(
                                    'px-1 text-xs text-muted-foreground',
                                    joinsNext && 'sr-only',
                                )}
                            >
                                {formatMessageClock(message.sent_at)}
                            </time>
                        </li>
                    </Fragment>
                );
            })}
        </ol>
    );
}
