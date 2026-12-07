import { Form, Head, usePage } from '@inertiajs/react';
import { Users } from 'lucide-react';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { PersonResultList } from '@/components/people/person-result-list';
import { PersonRoleTabs } from '@/components/people/person-role-tabs';
import { SearchIcon } from '@/components/search-icon';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated, PeopleFilters, PersonSearchResult } from '@/types';

type Props = {
    people: Paginated<PersonSearchResult>;
    filters: PeopleFilters;
};

export default function PeopleIndex({ people, filters }: Props) {
    const { currentSemester } = usePage().props;

    return (
        <>
            <Head title="Buscar pessoas" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:px-11">
                <header className="space-y-1">
                    <h1 className="text-3xl font-bold tracking-tight">
                        Buscar pessoas
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Descubra quem dá aula ou monitoria de cada disciplina.
                    </p>
                </header>

                <div className="flex flex-col gap-3">
                    <Form
                        {...PersonController.index.form()}
                        options={{ preserveState: true, replace: true }}
                        className="relative md:max-w-xl"
                    >
                        {filters.role && (
                            <input
                                type="hidden"
                                name="role"
                                value={filters.role}
                            />
                        )}
                        <SearchIcon className="pointer-events-none absolute top-1/2 left-3.5 h-[15px] w-3.5 -translate-y-1/2 text-primary" />
                        <Label htmlFor="search" className="sr-only">
                            Buscar pelo nome
                        </Label>
                        <Input
                            id="search"
                            name="search"
                            type="search"
                            defaultValue={filters.search ?? ''}
                            placeholder="Buscar pelo nome"
                            className="h-11 bg-card pl-10"
                        />
                    </Form>
                    <PersonRoleTabs filters={filters} />
                </div>

                {filters.search === null && (
                    <p className="flex items-start gap-2 text-sm text-muted-foreground">
                        <Users
                            className="mt-0.5 size-4 shrink-0 text-primary"
                            aria-hidden
                        />
                        Aparecem aqui os professores e os monitores das turmas
                        de {currentSemester}. Alunos que não são monitores não
                        são listados.
                    </p>
                )}

                {people.total === 0 && filters.search !== null && (
                    <EmptyState
                        title="Nenhum professor ou monitor encontrado"
                        description="Confira o nome ou troque o filtro de papel."
                    />
                )}

                {people.total > 0 && (
                    <div className="flex flex-col gap-4">
                        <PersonResultList people={people.data} />
                        <Pagination page={people} label="pessoas" />
                    </div>
                )}
            </div>
        </>
    );
}

PeopleIndex.layout = {
    breadcrumbs: [{ title: 'Buscar pessoas', href: PersonController.index() }],
};
