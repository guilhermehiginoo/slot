# Plano · SLOT-23

Spec aprovada por Guilherme Higino em 02/12/2026.

## Banco

- Migration `add_search_name_to_users_table`: coluna `search_name` (string, padrão `''`, com índice), preenchida para os usuários que já existem. Mesmo padrão da `courses.search_name` (R3).
- Model `User`: mutator de `name` que grava também `search_name` em minúsculas e sem acento. Fortify, perfil e seeders gravam pelo model, então a coluna fica sempre em dia.
- Scopes novos:
    - `ClassGroup::offered()`: turma do semestre atual com disciplina não arquivada.
    - `User::teaching()` e `User::monitoring()`: dá aula ou é monitor ativo de uma turma `offered`.
    - `User::listedInDirectory()`: `teaching` ou `monitoring` (R2).
    - `User::searchName(?string)` (R3).
- Nenhum model novo, então não há seeder novo: os seeders de turmas e monitores já criam professores e monitores do semestre.

## Backend

| Rota                | Controller@método        | FormRequest          | Policy                    |
| ------------------- | ------------------------ | -------------------- | ------------------------- |
| GET /pessoas        | `PersonController@index` | `IndexPeopleRequest` | auth + verified (R1)      |
| GET /pessoas/{user} | `PersonController@show`  | —                    | `UserPolicy::viewProfile` |

- `IndexPeopleRequest`: `search` (string, opcional, até 100) e `role` (`professor | monitor`, opcional).
- `UserPolicy::viewProfile`: `denyAsNotFound` se a pessoa não está em `listedInDirectory` (R6).
- Papel exibido: `professor` para quem tem `Role::Professor`, `monitor` para os outros listados. Só alunos são monitores (SLOT-10).

## Queries

- **index:** `User::listedInDirectory()->searchName()`, com o filtro `teaching()` ou `monitoring()` conforme o papel.
    - `select id, name, role`.
    - `with` de `taughtClassGroups` e `monitoredClassGroups` restritos a `offered()`, cada um com `course:id,code`.
    - Ordem por `name` e `id`, paginado de 15 em 15.
    - Cada item vai como `{id, name, role, courses: string[]}`, com os códigos sem repetir (R4).
- **show:** a pessoa (`id, name, role`) e as turmas `offered` dela, com `course:id,code,name` em ordem de código e número (R7).
    - Para monitor, os horários `active()->upcoming()` dele nas turmas `offered` em que ainda é monitor.
    - `with classGroup.course`, `withCount activeBookings`, ordem por `starts_at` e `id`, paginado de 15 em 15. Mesmo formato do `AvailableSlot`, com `class_group` = `"IMD0030 T01"` (R8).
    - `canBook` = quem vê não é a própria pessoa.
    - O e-mail nunca vai nas props (R7).

## Frontend

- `types/people.ts`: `PersonRole`, `PersonSearchResult`, `PersonProfile`, `PersonClassGroup`, `PeopleFilters`.
- `pages/people/index.tsx`: busca com `<Form>` do Inertia, abas de links Todos/Professores/Monitores (Wayfinder, com `aria-current`), orientação (`EmptyState`) acima da lista quando não há termo, `EmptyState` de "Nenhum professor ou monitor encontrado" e `Pagination` (R5).
- `components/people/person-result-list.tsx`: nome, papel e códigos das disciplinas, cada item com link para o perfil.
- `pages/people/show.tsx`:
    - Cabeçalho com nome, papel e um contêiner de ações vazio, que a SLOT-20 preenche (R9).
    - Lista de turmas com link para `CourseController.show`.
    - Para monitor, a seção de horários reaproveita `AvailableSlotList`, que ganha a prop `canBook`, e `Pagination`.
- `use-nav-space.ts`: item "Buscar pessoas" nos espaços do admin, do professor e do aluno (R10).
- 375px: lista em coluna, abas com `flex-wrap`, alvos de toque `min-h-11`.

## Testes

| Cenário da spec              | Teste                                                                                                |
| ---------------------------- | ---------------------------------------------------------------------------------------------------- |
| Buscar um monitor            | `tests/Feature/People/SearchPeopleTest::test_finds_a_monitor_by_name_ignoring_accents`               |
| Filtrar por papel            | `SearchPeopleTest::test_filters_by_role`                                                             |
| Busca sem termo              | `SearchPeopleTest::test_lists_everyone_alphabetically_without_search`                                |
| Alunos que não são monitores | `SearchPeopleTest::test_hides_people_outside_the_directory`                                          |
| Perfil do monitor            | `tests/Feature/People/PersonProfileTest::test_monitor_profile_shows_class_groups_and_bookable_slots` |
| Perfil do professor          | `PersonProfileTest::test_professor_profile_shows_class_groups_of_the_semester`                       |
| Perfil de quem não é público | `PersonProfileTest::test_private_profiles_are_not_found`                                             |

Extras:

- O visitante vai para o login.
- O monitor vê o próprio perfil sem poder agendar.
- `role` inválido devolve um erro de validação.
- A atualização do nome atualiza `search_name`.

## Riscos

- Usuário gravado fora do model ficaria com `search_name` vazio. Hoje só a migration de `admin_since` usa `DB::table('users')`, e ela não mexe no nome.
- O modo estrito acusa lazy loading: o papel e as disciplinas vêm só das relações carregadas com `with`.
- O professor que vê o perfil de um monitor vê o botão de agendar, igual à página da disciplina. A regra de quem pode agendar é a mesma da `BookingPolicy`.
