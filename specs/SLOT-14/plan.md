# Plano · SLOT-14

## Banco

- Migration `create_bookings_table` (agendamento da SLOT-15): `id`, `foreignId('slot_id')->constrained()->cascadeOnDelete()`, `foreignId('user_id')->constrained()` (aluno), `string('subject', 500)->nullable()`, `string('status', 10)->default('confirmed')`, `timestamps()`.
    - Índice `['slot_id', 'status']`: contagem de vagas ocupadas (R5).
    - Índice `user_id`: "Meus agendamentos" da SLOT-15.
- Enum `BookingStatus`: `confirmed`, `cancelled`, `attended`, `no_show`, como no backlog.
- Model `Booking`: fillable, cast do status, `slot()`, `student()` (`user_id`), scope `active()` (status diferente de `cancelled`).
- `BookingFactory`, com o estado `cancelled()`.
- `Slot`: `HasFactory`, `monitor()`, `bookings()`, `activeBookings()`, `remainingSeats()`, scopes `upcoming()` (começa depois de agora), `ofCurrentSemester(Course)` e `startingBetween(?from, ?to)`.
- `SlotFactory` (não existia): turma, monitor, início amanhã às 14h, fim às 16h, "Sala A101", 4 vagas.
- `BookingSeeder`, depois do `SlotSeeder` (R9): no primeiro horário futuro do `monitor@slot.test` em IMD0030 T02 (4 vagas), 4 agendamentos (lotado); no primeiro do João em IMD0030 T01, 2 confirmados e 1 cancelado. `firstOrCreate` por horário e aluno.

## Backend

| Rota                        | Controller@método       | FormRequest                 | Autorização                           |
| --------------------------- | ----------------------- | --------------------------- | ------------------------------------- |
| `GET /disciplinas/{course}` | `CourseController@show` | `Courses\ShowCourseRequest` | `Gate::authorize('view', disciplina)` |

- `ShowCourseRequest`: `authorize()` chama o `Gate::authorize('view')` que já existia no controller, para a disciplina arquivada continuar em 404. Regras: `from` e `to` `nullable`, `date_format:Y-m-d`, `to` `after_or_equal:from`, com as mensagens da R6. Método `period()` devolve o início do dia de `from` e o fim do dia de `to` no fuso `Slot::TIMEZONE`, em UTC.
- Sem Action: a rota só lê.

## Queries

- Horários: `Slot::active()->upcoming()->ofCurrentSemester($course)->startingBetween(...)` (`whereIn` nas turmas da disciplina no semestre atual), `select` só das colunas usadas, `with(['monitor:id,name', 'classGroup:id,number'])`, `withCount('activeBookings as booked_seats')`, `orderBy('starts_at')->orderBy('id')`, `paginate(15)->withQueryString()`. Três queries, sem N+1.
- `through()` com `id`, `monitor` (nome), `class_group` (número), `starts_at` e `ends_at` em ISO 8601 no fuso de Natal, `location`, `capacity` e `remaining_seats` (nunca negativo).
- Props novas: `slots` e `filters {from, to}`.

## Frontend

- `types/courses.ts`: `AvailableSlot` e `SlotPeriodFilters`.
- `lib/dates.ts`: `formatSlotPeriod(startsAt, endsAt)` com `Intl.DateTimeFormat` no fuso `America/Fortaleza`.
- `components/courses/slot-period-filter.tsx`: `<Form>` GET para `CourseController.show`, campos `date` "De" e "Até" com `InputError`, "Filtrar" e o link "Limpar".
- `components/courses/available-slot-list.tsx`: cards até `lg:` e tabela a partir dele; "Lotado" em `Badge` quando `remaining_seats` é 0.
- `pages/courses/show.tsx`: seção "Horários disponíveis" com o filtro, a lista, `Pagination label="horários"` e `EmptyState`.
- 375px: campos empilhados, botões com 44px, sem rolagem horizontal.

## Testes

`tests/Feature/Courses/AvailableSlotsTest`, com o relógio fixo (`travelTo`):

| Cenário da spec                                | Teste                                                |
| ---------------------------------------------- | ---------------------------------------------------- |
| Horários na página da disciplina               | `test_lists_the_slots_of_every_class_group_by_start` |
| Horários lotados                               | `test_full_slots_have_no_remaining_seats`            |
| Só horários futuros e ativos do semestre atual | `test_hides_past_cancelled_and_other_semester_slots` |
| Filtrar por período                            | `test_filters_by_period_in_natal_time`               |

Apoio: 15 por página mantendo o filtro; "Até" antes de "De" e data inválida; disciplina arquivada continua 404; nenhum e-mail nos horários. `DatabaseSeederTest`: agendamentos do seeder, horário lotado e rodar duas vezes.

## Riscos

- Fuso: os horários são gravados em UTC; o filtro converte o dia de Natal para UTC antes de comparar. O teste usa um horário às 22h de Natal (01h UTC do dia seguinte).
- O `SlotSeeder` só cria horários quando não há futuros; o `BookingSeeder` pega o primeiro horário futuro de cada monitor, então rodar de novo cai no mesmo horário.
