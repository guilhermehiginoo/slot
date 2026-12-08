import { Head, Link, router, usePoll } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react';
import { ArrowLeft, MessageCircle } from 'lucide-react';
import { useEffect, useRef } from 'react';
import ConversationController from '@/actions/App/Http/Controllers/ConversationController';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import { ConversationReviewDialog } from '@/components/conversations/conversation-review-dialog';
import { InboxLayout } from '@/components/conversations/inbox-layout';
import { MessageForm } from '@/components/conversations/message-form';
import { MessageList } from '@/components/conversations/message-list';
import { EmptyState } from '@/components/empty-state';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import type {
    ConversationMessage,
    ConversationSummary,
    ConversationParticipant,
    Paginated,
    ReviewableClassGroup,
} from '@/types';

type Props = {
    conversation: { id: number };
    participant: ConversationParticipant;
    messages: Paginated<ConversationMessage>;
    reviewableClassGroups: ReviewableClassGroup[] | null;
    conversations: Paginated<ConversationSummary>;
};

const livePropKeys = [
    'messages',
    'unreadMessages',
    'reviewableClassGroups',
    'conversations',
];

type MessageSentPayload = { id: number; sender_id: number };

const pageLinkClass =
    'inline-flex min-h-11 items-center self-center text-sm font-medium text-primary underline-offset-4 hover:underline';

export default function ConversationShow({
    conversation,
    participant,
    messages,
    reviewableClassGroups,
    conversations,
}: Props) {
    const getInitials = useInitials();
    const endOfMessages = useRef<HTMLDivElement>(null);
    const hasScrolled = useRef(false);
    const lastMessageId = messages.data.at(-1)?.id;
    const isLatestPage = messages.prev_page_url === null;
    const { start, stop } = usePoll(
        5000,
        { only: livePropKeys },
        { autoStart: false },
    );

    useEffect(() => {
        if (isLatestPage) {
            start();
        }

        return stop;
    }, [isLatestPage, start, stop]);

    useEcho<MessageSentPayload>(
        `conversations.${conversation.id}`,
        '.message.sent',
        (payload) => {
            if (isLatestPage && payload.sender_id === participant.id) {
                router.reload({ only: livePropKeys });
            }
        },
        [participant.id, isLatestPage],
    );

    useEcho<MessageSentPayload>(
        `conversations.${conversation.id}`,
        '.message.updated',
        (payload) => {
            if (payload.sender_id === participant.id) {
                router.reload({ only: livePropKeys });
            }
        },
        [participant.id],
    );

    useEffect(() => {
        if (!isLatestPage || lastMessageId === undefined) {
            return;
        }

        const reduceMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        endOfMessages.current?.scrollIntoView({
            block: 'end',
            behavior: hasScrolled.current && !reduceMotion ? 'smooth' : 'auto',
        });
        hasScrolled.current = true;
    }, [isLatestPage, lastMessageId]);

    return (
        <>
            <Head title={`Conversa com ${participant.name}`} />

            <InboxLayout
                conversations={conversations}
                activeId={conversation.id}
            >
                <header className="border-b bg-background px-4 py-3 md:px-11 lg:flex lg:h-17 lg:shrink-0 lg:items-center lg:px-6 lg:py-0">
                    <div className="mx-auto flex w-full max-w-3xl flex-wrap items-center gap-3 md:flex-nowrap">
                        <Link
                            href={ConversationController.index()}
                            aria-label="Voltar para Mensagens"
                            className="inline-flex size-11 shrink-0 items-center justify-center rounded-md hover:bg-muted lg:hidden"
                        >
                            <ArrowLeft className="size-5" aria-hidden />
                        </Link>
                        <Avatar className="size-10 shrink-0">
                            <AvatarFallback className="bg-primary/10 font-semibold text-primary">
                                {getInitials(participant.name)}
                            </AvatarFallback>
                        </Avatar>
                        <div className="min-w-0">
                            <p className="text-xs text-muted-foreground">
                                Conversa com
                            </p>
                            <h1 className="truncate text-lg font-semibold tracking-tight md:text-xl">
                                {participant.profile_visible ? (
                                    <Link
                                        href={PersonController.show(
                                            participant.id,
                                        )}
                                        className="underline-offset-4 hover:underline"
                                    >
                                        {participant.name}
                                    </Link>
                                ) : (
                                    participant.name
                                )}
                            </h1>
                        </div>
                        {reviewableClassGroups && (
                            <div className="w-full md:ml-auto md:w-auto">
                                <ConversationReviewDialog
                                    conversationId={conversation.id}
                                    monitorName={participant.name}
                                    classGroups={reviewableClassGroups}
                                />
                            </div>
                        )}
                    </div>
                </header>

                <section
                    aria-label="Histórico da conversa"
                    className="flex flex-1 flex-col gap-4 bg-muted/40 px-4 py-6 md:px-11 lg:min-h-0 lg:overflow-y-auto lg:px-6"
                >
                    <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4">
                        {messages.next_page_url && (
                            <Link
                                href={messages.next_page_url}
                                preserveScroll
                                className={pageLinkClass}
                            >
                                Mensagens anteriores
                            </Link>
                        )}

                        {messages.total === 0 ? (
                            <div className="my-auto">
                                <EmptyState
                                    icon={
                                        <MessageCircle className="size-6 text-primary" />
                                    }
                                    title="Nenhuma mensagem ainda"
                                    description={`Escreva abaixo para começar a conversa com ${participant.name}.`}
                                />
                            </div>
                        ) : (
                            <div className="mt-auto">
                                <MessageList
                                    conversationId={conversation.id}
                                    messages={messages.data}
                                />
                            </div>
                        )}

                        {messages.prev_page_url && (
                            <Link
                                href={messages.prev_page_url}
                                className={pageLinkClass}
                            >
                                Mensagens mais recentes
                            </Link>
                        )}

                        <div ref={endOfMessages} className="scroll-mb-32" />
                    </div>
                </section>

                <div className="sticky bottom-0 border-t bg-background/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur supports-[backdrop-filter]:bg-background/80 md:px-11 lg:px-6">
                    <div className="mx-auto max-w-3xl">
                        <MessageForm conversationId={conversation.id} />
                    </div>
                </div>
            </InboxLayout>
        </>
    );
}

ConversationShow.layout = {
    breadcrumbs: [{ title: 'Mensagens', href: ConversationController.index() }],
};
