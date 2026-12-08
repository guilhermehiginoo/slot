import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import { personRoleLabels } from '@/lib/people';
import type { PersonSearchResult } from '@/types';

export function PersonResultList({ people }: { people: PersonSearchResult[] }) {
    return (
        <ul className="flex flex-col divide-y rounded-xl border bg-card">
            {people.map((person) => (
                <li
                    key={person.id}
                    className="first:rounded-t-xl last:rounded-b-xl"
                >
                    <Link
                        href={PersonController.show(person.id)}
                        className="flex min-h-14 items-center gap-3 rounded-[inherit] px-4 py-3 transition-colors hover:bg-accent"
                    >
                        <span className="flex min-w-0 flex-1 flex-col">
                            <span className="font-semibold break-words">
                                {person.name}
                            </span>
                            <span className="text-sm text-muted-foreground">
                                {personRoleLabels[person.role]} ·{' '}
                                {person.courses.join(', ')}
                            </span>
                        </span>
                        <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                    </Link>
                </li>
            ))}
        </ul>
    );
}
