import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import type { CourseSearchResult } from '@/types';

function plural(count: number, one: string, many: string): string {
    return `${count} ${count === 1 ? one : many}`;
}

export function CourseResultList({
    courses,
}: {
    courses: CourseSearchResult[];
}) {
    return (
        <ul className="flex flex-col divide-y rounded-xl border bg-card">
            {courses.map((course) => (
                <li
                    key={course.code}
                    className="first:rounded-t-xl last:rounded-b-xl"
                >
                    <Link
                        href={CourseController.show(course.code)}
                        className="flex min-h-14 items-center gap-3 rounded-[inherit] px-4 py-3 transition-colors hover:bg-accent"
                    >
                        <span className="flex flex-1 flex-col gap-0.5">
                            <span>
                                <span className="font-semibold">
                                    {course.code}
                                </span>
                                {' – '}
                                {course.name}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {plural(
                                    course.monitors_count,
                                    'monitor',
                                    'monitores',
                                )}
                                {' · '}
                                {plural(
                                    course.open_slots_count,
                                    'horário aberto',
                                    'horários abertos',
                                )}
                            </span>
                        </span>
                        <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                    </Link>
                </li>
            ))}
        </ul>
    );
}
