import { Form, Head, Link, usePage } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import ConversationController from '@/actions/App/Http/Controllers/ConversationController';
import CourseController from '@/actions/App/Http/Controllers/CourseController';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import { AvailableSlotList } from '@/components/courses/available-slot-list';
import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { personRoleLabels } from '@/lib/people';
import type {
    AvailableSlot,
    Paginated,
    PersonClassGroup,
    PersonProfile,
} from '@/types';

type Props = {
    person: PersonProfile;
    classGroups: PersonClassGroup[];
    slots: Paginated<AvailableSlot> | null;
    canBook: boolean;
    canMessage: boolean;
};

export default function PersonShow({
    person,
    classGroups,
    slots,
    canBook,
    canMessage,
}: Props) {
    const { currentSemester } = usePage().props;
    const classGroupsTitle =
        person.role === 'professor'
            ? `Dá aula em ${currentSemester}`
            : `Monitor em ${currentSemester}`;

    return (
        <>
            <Head title={person.name} />

            <div className="flex flex-1 flex-col gap-8 p-4 md:px-11">
                <header className="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                    <div className="min-w-0 space-y-2">
                        <h1 className="text-3xl font-bold tracking-tight break-words">
                            {person.name}
                        </h1>
                        <Badge variant="secondary">
                            {personRoleLabels[person.role]}
                        </Badge>
                    </div>
                    <div
                        data-slot="person-actions"
                        className="flex flex-wrap gap-2 empty:hidden"
                    >
                        {canMessage && (
                            <Form
                                {...ConversationController.store.form(
                                    person.id,
                                )}
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        className="min-h-11"
                                        disabled={processing}
                                    >
                                        <MessageCircle />
                                        Enviar mensagem
                                    </Button>
                                )}
                            </Form>
                        )}
                    </div>
                </header>

                <section className="flex flex-col gap-4">
                    <h2 className="text-xl font-semibold">
                        {classGroupsTitle}
                    </h2>
                    <ul className="flex flex-col divide-y rounded-xl border bg-card">
                        {classGroups.map((classGroup) => (
                            <li
                                key={classGroup.id}
                                className="first:rounded-t-xl last:rounded-b-xl"
                            >
                                <Link
                                    href={CourseController.show(
                                        classGroup.course.code,
                                    )}
                                    className="flex min-h-14 flex-col justify-center rounded-[inherit] px-4 py-3 transition-colors hover:bg-accent"
                                >
                                    <span>
                                        <span className="font-semibold">
                                            {classGroup.course.code}
                                        </span>
                                        {' · '}
                                        {classGroup.course.name}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        Turma {classGroup.number}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>

                {slots !== null && (
                    <section className="flex flex-col gap-4">
                        <h2 className="text-xl font-semibold">
                            Próximos horários
                        </h2>
                        {slots.total > 0 ? (
                            <div className="flex flex-col gap-4">
                                <AvailableSlotList
                                    slots={slots.data}
                                    canBook={canBook}
                                />
                                <Pagination page={slots} label="horários" />
                            </div>
                        ) : (
                            <EmptyState
                                title="Nenhum horário disponível"
                                description="Este monitor ainda não publicou horários futuros."
                            />
                        )}
                    </section>
                )}
            </div>
        </>
    );
}

PersonShow.layout = {
    breadcrumbs: [{ title: 'Buscar pessoas', href: PersonController.index() }],
};
