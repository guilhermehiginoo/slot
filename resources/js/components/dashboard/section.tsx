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
            <header className="mb-3 flex items-center justify-between gap-3">
                <h2 className="min-w-0 text-lg font-semibold tracking-tight">
                    {title}
                </h2>
                {action && (
                    <Button
                        asChild
                        variant="ghost"
                        className="-mr-3 min-h-11 shrink-0 text-primary hover:text-primary"
                    >
                        <Link href={action.href}>{action.title}</Link>
                    </Button>
                )}
            </header>
            {children}
        </section>
    );
}
