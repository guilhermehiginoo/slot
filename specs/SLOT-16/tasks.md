# Tasks · SLOT-16

- [x] T1 · Cancelar um agendamento próprio pelo backend.
    - Começar por `tests/Feature/Bookings/CancelBookingTest.php` com os dois cenários da spec. Cobrir histórico, vaga liberada, configuração, limite e autorização.
    - Integrar rota, policy, configuração e ação com o fluxo de agendamentos da SLOT-15.
- [x] T2 · Cancelar pela lista de **Meus agendamentos**.
    - Confirmar a ação, exibir o erro de prazo e atualizar o status da reserva após sucesso.
    - Conferir o fluxo no navegador a 375 px e rodar `composer ci:check`.
