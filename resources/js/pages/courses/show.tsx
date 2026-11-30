import { Head, usePage } from '@inertiajs/react';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import { AvailableSlotList } from '@/components/courses/available-slot-list';
import { ClassGroupCard } from '@/components/courses/class-group-card';
import { SlotPeriodFilter } from '@/components/courses/slot-period-filter';
import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import type {
    AvailableSlot,
    CourseClassGroup,
    CourseDetails,
    Paginated,
    SlotPeriodFilters,
} from '@/types';

type Props = {
    course: CourseDetails;
    classGroups: CourseClassGroup[];
    pastProfessors: string[];
    slots: Paginated<AvailableSlot>;
    filters: SlotPeriodFilters;
};

export default function CourseShow({
    course,
    classGroups,
    pastProfessors,
    slots,
    filters,
}: Props) {
    const { currentSemester } = usePage().props;

    return (
        <>
            <Head title={course.code} />

            <div className="flex flex-1 flex-col gap-8 p-4 md:px-11">
                <header className="space-y-1">
                    <h1 className="text-3xl font-bold tracking-tight">
                        {course.code}
                    </h1>
                    <p className="text-muted-foreground">
                        {course.name}
                        {course.workload_hours !== null &&
                            ` · ${course.workload_hours}h`}
                    </p>
                </header>

                {course.description && (
                    <p className="max-w-3xl whitespace-pre-line">
                        {course.description}
                    </p>
                )}

                <section className="flex flex-col gap-4">
                    <h2 className="text-xl font-semibold">
                        Turmas em {currentSemester}
                    </h2>
                    {classGroups.length > 0 ? (
                        <div className="grid gap-4 md:grid-cols-2">
                            {classGroups.map((classGroup) => (
                                <ClassGroupCard
                                    key={classGroup.id}
                                    classGroup={classGroup}
                                />
                            ))}
                        </div>
                    ) : (
                        <EmptyState
                            title="Nenhuma turma neste semestre"
                            description="As turmas aparecem aqui quando o admin as cadastrar."
                        />
                    )}
                </section>

                <section className="flex flex-col gap-4">
                    <h2 className="text-xl font-semibold">
                        Horários disponíveis
                    </h2>
                    <SlotPeriodFilter
                        courseCode={course.code}
                        filters={filters}
                    />
                    {slots.total > 0 ? (
                        <div className="flex flex-col gap-4">
                            <AvailableSlotList slots={slots.data} />
                            <Pagination page={slots} label="horários" />
                        </div>
                    ) : (
                        <EmptyState
                            title="Nenhum horário disponível"
                            description="Os monitores ainda não publicaram horários para este período."
                        />
                    )}
                </section>

                {pastProfessors.length > 0 && (
                    <section className="flex flex-col gap-4">
                        <h2 className="text-xl font-semibold">
                            Professores anteriores
                        </h2>
                        <ul className="flex flex-wrap gap-2">
                            {pastProfessors.map((name) => (
                                <li
                                    key={name}
                                    className="rounded-full border bg-card px-3 py-1 text-sm"
                                >
                                    {name}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

CourseShow.layout = {
    breadcrumbs: [
        { title: 'Buscar disciplinas', href: CourseController.index() },
    ],
};
