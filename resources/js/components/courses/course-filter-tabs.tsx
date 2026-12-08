import { Link } from '@inertiajs/react';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import { cn } from '@/lib/utils';
import type { CourseFilter, CourseFilters } from '@/types';

export const courseFilterLabels: Record<CourseFilter, string> = {
    all: 'Todas',
    with_monitors: 'Com monitor',
    with_slots: 'Com horário aberto',
};

export function CourseFilterTabs({ filters }: { filters: CourseFilters }) {
    return (
        <nav aria-label="Filtrar disciplinas" className="flex flex-wrap gap-2">
            {(Object.keys(courseFilterLabels) as CourseFilter[]).map(
                (filter) => {
                    const current = filters.filter === filter;

                    return (
                        <Link
                            key={filter}
                            href={CourseController.index({
                                query: {
                                    search: filters.search ?? undefined,
                                    filter,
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
                            {courseFilterLabels[filter]}
                        </Link>
                    );
                },
            )}
        </nav>
    );
}
