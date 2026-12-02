import { Link } from '@inertiajs/react';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import { cn } from '@/lib/utils';
import type { PeopleFilters, PersonRole } from '@/types';

const tabs: { role: PersonRole | null; label: string }[] = [
    { role: null, label: 'Todos' },
    { role: 'professor', label: 'Professores' },
    { role: 'monitor', label: 'Monitores' },
];

export function PersonRoleTabs({ filters }: { filters: PeopleFilters }) {
    return (
        <nav aria-label="Filtrar por papel" className="flex flex-wrap gap-2">
            {tabs.map(({ role, label }) => {
                const current = filters.role === role;

                return (
                    <Link
                        key={label}
                        href={PersonController.index({
                            query: {
                                search: filters.search ?? undefined,
                                role: role ?? undefined,
                            },
                        })}
                        preserveState
                        aria-current={current ? 'page' : undefined}
                        className={cn(
                            'inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-medium transition-colors',
                            current
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'bg-card hover:bg-accent',
                        )}
                    >
                        {label}
                    </Link>
                );
            })}
        </nav>
    );
}
