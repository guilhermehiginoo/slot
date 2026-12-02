# Plano · SLOT-18

- Reutilizar as ações `CreateBooking`, `CancelBooking` e `CancelSlot`. Cada ação enfileira a notificação correspondente a uma alteração bem-sucedida.
- Usar notificações Laravel pelo canal de e-mail, com `ShouldQueue` e `afterCommit()`. Incluir disciplina, turma e horário no fuso de Natal.
- Serializar as alterações do agendamento com o cancelamento do horário pelo bloqueio do horário. Quando o monitor cancela, atualizar as reservas confirmadas na mesma transação e notificar apenas os alunos dessas reservas.
- Cobrir destinatários, fila, conteúdo do e-mail, histórico, rejeição e repetição em `tests/Feature/Bookings/BookingNotificationsTest.php`.
