import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import type { NavItem } from '@/types';

export function DashboardSection({
    title,
    action,
    children,
}: {
    title: string;
    action?: NavItem;
    children: ReactNode;
}) {
    return (
        <section className="min-w-0 rounded-xl border bg-card p-4 md:p-5">
            <header className="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-lg font-semibold tracking-tight">
                    {title}
                </h2>
                {action && (
                    <Button asChild variant="ghost" className="min-h-11">
                        <Link href={action.href}>{action.title}</Link>
                    </Button>
                )}
            </header>
            {children}
        </section>
    );
}
