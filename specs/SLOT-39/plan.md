# Plano · SLOT-39

## Banco

- Migration `cancel_confirmed_bookings_of_cancelled_slots` (R4): `update bookings set status = 'cancelled'` onde `status = 'confirmed'` e o horário tem `cancelled_at`. O `down()` não desfaz (ver Suposições da spec).

## Backend

- `CancelSlot` já cancela os agendamentos confirmados e avisa cada aluno uma vez (R1, R2); o teste `BookingNotificationsTest::test_slot_cancellation_notifies_only_students_with_confirmed_bookings` cobre isso.
- `RemoveClassMonitor` (R1, R2, R3): continua marcando a monitoria como removida, mas os horários futuros ativos dele na turma passam pelo `CancelSlot`, um por um, dentro da mesma transação. Assim o cancelamento dos agendamentos e os e-mails ficam num lugar só, e o `updated === 0` do `CancelSlot` evita e-mail duplicado.
- `BookingController@index` não muda: já manda `status` e `slot.cancelled`.

## Frontend

- `lib/booking-status.ts`: `bookingStatusOf(booking)` devolve "Cancelado pelo monitor" quando `slot.cancelled` e, senão, o rótulo do status (R5).
- `components/bookings/booking-list.tsx`: os dois lugares (cards e tabela) usam `bookingStatusOf`.

## Testes

`tests/Feature/Bookings/CancelledSlotBookingsTest`:

| Cenário da spec                                                | Teste                                                                               |
| -------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| Monitor cancela horário com agendamentos                       | `test_cancelling_a_slot_cancels_its_confirmed_bookings`                             |
| Remover o monitor cancela os agendamentos dos horários futuros | `test_removing_the_monitor_cancels_the_bookings_of_future_slots`                    |
| Agendamentos antigos de horários cancelados                    | `test_the_migration_cancels_confirmed_bookings_of_cancelled_slots`                  |
| O aluno vê quem cancelou                                       | `test_my_bookings_tell_slot_cancellations_apart` (props) e conferência no navegador |

## Riscos

- O `CancelSlot` abre a própria transação e trava o monitor; dentro da transação do `RemoveClassMonitor`, que já trava o mesmo monitor, vira um savepoint no mesmo processo.
- Os e-mails usam `afterCommit()`: só saem se a remoção inteira der certo.
