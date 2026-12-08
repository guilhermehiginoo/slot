import { Link } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import type { ReactNode } from 'react';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import { ConversationList } from '@/components/conversations/conversation-list';
import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { ConversationSummary, Paginated } from '@/types';

type Props = {
    conversations: Paginated<ConversationSummary>;
    activeId?: number;
    children: ReactNode;
};

export function InboxLayout({ conversations, activeId, children }: Props) {
    const hasActive = activeId !== undefined;
    const Title = hasActive ? 'h2' : 'h1';

    return (
        <div className="flex flex-1 flex-col lg:grid lg:h-[calc(100svh-4rem)] lg:flex-none lg:grid-cols-[22rem_minmax(0,1fr)] lg:grid-rows-[minmax(0,1fr)] lg:overflow-hidden">
            <aside
                aria-label="Conversas"
                className={cn(
                    'min-h-0 flex-1 flex-col lg:border-r lg:bg-card',
                    hasActive ? 'hidden lg:flex' : 'flex',
                )}
            >
                <div className="mx-auto flex min-h-0 w-full max-w-3xl flex-1 flex-col lg:max-w-none">
                    <div className="px-4 pt-4 pb-4 md:px-6 md:pt-8 lg:flex lg:h-17 lg:shrink-0 lg:items-center lg:py-0">
                        <Title className="text-3xl font-bold tracking-tight lg:text-xl">
                            Mensagens
                        </Title>
                        <p className="mt-1 text-sm text-muted-foreground lg:sr-only">
                            Suas conversas com monitores, professores e alunos.
                        </p>
                    </div>
                    {conversations.data.length === 0 ? (
                        <div className="px-4 md:px-6">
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
                        </div>
                    ) : (
                        <div
                            scroll-region=""
                            className="mx-4 overflow-hidden rounded-xl border bg-card md:mx-6 lg:mx-0 lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:rounded-none lg:border-x-0 lg:border-b-0"
                        >
                            <ConversationList
                                conversations={conversations.data}
                                activeId={activeId}
                            />
                        </div>
                    )}
                    <div
                        className={cn(
                            'px-4 py-4 md:px-6 lg:border-t',
                            conversations.last_page === 1 && 'lg:hidden',
                        )}
                    >
                        <Pagination page={conversations} label="conversas" />
                    </div>
                </div>
            </aside>
            <div
                className={cn(
                    'min-h-0 min-w-0 flex-1 flex-col',
                    hasActive ? 'flex' : 'hidden lg:flex',
                )}
            >
                {children}
            </div>
        </div>
    );
}
