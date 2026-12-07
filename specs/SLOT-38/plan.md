# Plano · SLOT-38

## Backend

- `SaveSlot::handle`, na edição: dentro da transação, trava o horário com `lockForUpdate` e, se `activeBookings()->exists()`, lança `ValidationException` em `starts_at` com a mensagem da R1, antes de qualquer outra conferência que grave algo (R1, R2). A criação não muda.
- `CreateBooking` já trava o horário com `lockForUpdate`, então agendar e editar ao mesmo tempo ficam em fila (R2).
- `SlotController@index`: `withCount('activeBookings as booked_seats')` e `editable` passa a exigir `booked_seats === 0`; a prop leva também `booked_seats` (R4).
- A policy `update` continua só com dono e monitoria: a recusa por agendamento é uma regra de negócio com mensagem, não um 403.

## Frontend

- `components/monitoring/slot-form.tsx`: `MonitorSlot` ganha `booked_seats`.
- `pages/monitoring/slots/index.tsx`: sem `editable` e com `booked_seats > 0`, mostra "Com agendamentos" no lugar de "Editar" (R4).

## Testes

`tests/Feature/Monitoring/EditBookedSlotTest`:

| Cenário da spec                                          | Teste                                                   |
| -------------------------------------------------------- | ------------------------------------------------------- |
| Horário com agendamentos não pode ser editado            | `test_slots_with_bookings_cannot_be_edited`             |
| Data e local também ficam bloqueados                     | `test_date_and_location_of_booked_slots_stay_the_same`  |
| Horário só com agendamentos cancelados continua editável | `test_slots_with_only_cancelled_bookings_can_be_edited` |
| A tela não oferece editar horário agendado               | `test_the_slot_list_only_offers_edit_without_bookings`  |

`ManageSlotsTest` (edição sem agendamentos) continua verde.

## Riscos

- O `SaveSlot` faz várias conferências antes de gravar; a nova vem logo depois de travar o horário, para a mensagem certa aparecer mesmo quando outra regra também falharia.
