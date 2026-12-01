# Plano · SLOT-15

## Banco

- A tabela `bookings` (`2026_11_30_000000_create_bookings_table`), o enum `BookingStatus` e o model `Booking` já existem do SLOT-14 e atendem aos campos exigidos (`slot_id`, `user_id`, `subject`, `status`).
- Model `User`: adicionar relação `bookings(): HasMany<Booking, $this>`.
- Model `Booking`: manter `fillable`, `casts()` (`BookingStatus::class`), `slot()`, `student()` e scope `active()`.

## Backend

| Rota                                 | Controller@método         | FormRequest                    | Action                   | Policy                  |
| ------------------------------------ | ------------------------- | ------------------------------ | ------------------------ | ----------------------- |
| `GET /meus-agendamentos`             | `BookingController@index` | —                              | —                        | `BookingPolicy@viewAny` |
| `POST /horarios/{slot}/agendamentos` | `BookingController@store` | `Bookings\StoreBookingRequest` | `Bookings\CreateBooking` | `BookingPolicy@create`  |

- `BookingPolicy`:
    - `viewAny(User $user)`: `true` (cada usuário lista apenas os próprios agendamentos).
    - `create(User $user, Slot $slot)`: verifica se a disciplina do horário está ativa (`Course::query()->active()->whereRelation('classGroups', 'id', $slot->class_group_id)->exists()`); se arquivada, retorna `Response::denyAsNotFound()` (404). As regras de negócio de negócio (próprio horário, conflito, lotação) ficam na Action retornando 422 para o modal exibir a mensagem exata.
- `StoreBookingRequest`:
    - `authorize()`: `Gate::authorize('create', [Booking::class, $this->route('slot')])`
    - `rules()`: `'subject' => ['nullable', 'string', 'max:500']`
    - `messages()`: `'subject.max' => 'O assunto pode ter no máximo 500 caracteres.'`
- Action `Bookings\CreateBooking::handle(User $student, Slot $slot, ?string $subject = null): Booking`:
    - Roda em `DB::transaction(..., attempts: 3)` adquirindo `lockForUpdate()` em `User` (`$student->id`) e em `Slot` (`$slot->id`).
    - Verifica se o horário foi cancelado (`$lockedSlot->cancelled_at !== null`) ou já começou (`$lockedSlot->starts_at->lessThanOrEqualTo(now())`) → `ValidationException` em `'slot'` (`'Este horário não está mais disponível'`).
    - Verifica se `$lockedSlot->monitor_id === $student->id` → `ValidationException` em `'slot'` (`'Você não pode agendar o seu próprio horário'`). (R5)
    - Verifica se `$student` tem agendamento ativo (`Booking::active()`) cujo slot não esteja cancelado (`whereNull('cancelled_at')`) e seja o mesmo `slot_id` ou tenha intervalo sobreposto (`starts_at < $lockedSlot->ends_at` e `ends_at > $lockedSlot->starts_at`) → `ValidationException` em `'slot'` (`'Você já tem um agendamento neste horário'`). (R6)
    - Conta ocupação com `$lockedSlot->activeBookings()->count()`; se `>= $lockedSlot->capacity`, lança `ValidationException` em `'slot'` (`'Este horário está lotado'`). (R3)
    - Normaliza assunto vazio/espaços para `null` e cria o `Booking` com `BookingStatus::Confirmed`. (R2)

## Queries

- `BookingController@index`:
    - `Booking::query()->where('bookings.user_id', $request->user()->id)`
    - Join com `slots` apenas para ordenação (`slots.starts_at`, `slots.id`) mantendo `select(['bookings.id', 'bookings.slot_id', 'bookings.subject', 'bookings.status'])`
    - Eager loading restrito sem e-mails: `with(['slot:id,class_group_id,monitor_id,starts_at,ends_at,location', 'slot.monitor:id,name', 'slot.classGroup:id,course_id,number', 'slot.classGroup.course:id,code,name'])`
    - Paginação `paginate(15)->withQueryString()` e mapeamento via `through(...)` com `starts_at` e `ends_at` em ISO 8601 no fuso `Slot::TIMEZONE` (`America/Fortaleza`), sem N+1 e sem e-mails. (R10)
- `CourseController@show`: permanece inalterado, mantendo `AvailableSlotsTest.php` intacto. (R8)

## Frontend

- `types/bookings.ts` + export em `types/index.ts`: `BookingStatus`, `StudentBooking`.
- `components/courses/book-slot-dialog.tsx`: `Dialog` com resumo do horário (`formatSlotPeriod`, monitor, turma, local), `<Form>` do Inertia apontando para `BookingController.store.form(slot.id)`, `Textarea` para `subject` (`maxLength={500}`), exibição de erros `errors.slot` e `errors.subject` via `InputError` e botões com `min-h-11` (`h-11`). (R7)
- `components/courses/available-slot-list.tsx`: adicionar botão `"Agendar"` quando `slot.remaining_seats > 0` (nos cards mobile e na tabela desktop), abrindo `BookSlotDialog`. (R7, R9)
- `components/bookings/booking-list.tsx` e `pages/bookings/index.tsx`: listagem responsiva de "Meus agendamentos" (cards até `lg:`, tabela a partir de `lg:`), badge de status em português, `Pagination` (`label="agendamentos"`) e `EmptyState` com link para buscar disciplinas. (R9, R10)
- `hooks/use-nav-space.ts`: adicionar item `"Meus agendamentos"` apontando para `BookingController.index()`.

## Testes

| Cenário da spec                 | Teste                                                                                                             |
| ------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Agendar um horário              | `tests/Feature/Bookings/CreateBookingTest::test_student_books_a_slot_with_subject`                                |
| Disputa pela última vaga        | `tests/Feature/Bookings/CreateBookingTest::test_only_one_student_gets_the_last_seat_under_concurrency`            |
| Agendar o próprio horário       | `tests/Feature/Bookings/CreateBookingTest::test_monitor_cannot_book_own_slot`                                     |
| Agendamento em conflito         | `tests/Feature/Bookings/CreateBookingTest::test_student_cannot_book_overlapping_or_duplicate_slot`                |
| Listagem em "Meus agendamentos" | `tests/Feature/Bookings/MyBookingsTest` (paginação 15, ordenação, isolamento entre alunos, sem e-mails e sem N+1) |

Apoio: assunto opcional até 500 caracteres (acima falha com 422), horário cancelado ou passado recusado, disciplina arquivada em 404, agendamento cancelado ou horário anterior cancelado não gera conflito, horários adjacentes permitidos.

## Riscos

- **SQLite e concorrência em testes:** no SQLite, conexões simultâneas podem retornar `SQLITE_BUSY` se não houver lock/transação ou podem rodar em memória onde há uma única conexão. O `CreateBooking` usa `DB::transaction(..., attempts: 3)` com `lockForUpdate()` (funciona em MySQL/Postgres e dentro do SQLite com serialização transacional) e o teste cobre tanto a recusa sequencial da última vaga após confirmação quanto a verificação com `DB::listen`/transação.
- **Lazy loading em strict mode:** `BookingPolicy::create` e `BookingController@index` usam queries/eager loading explícitos (`select()` + `with()`) para nunca disparar `LazyLoadingViolationException`.
