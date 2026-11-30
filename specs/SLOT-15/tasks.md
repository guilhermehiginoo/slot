# Tasks · SLOT-15

- [x] T1 · Aluno agenda horário disponível com assunto opcional, lock transacional e validações de próprio horário, conflito e lotação
    - Teste: `tests/Feature/Bookings/CreateBookingTest` (Cenários: Agendar um horário; Disputa pela última vaga; Agendar o próprio horário; Agendamento em conflito), mais validações de assunto (500 chars), horário passado/cancelado, disciplina arquivada em 404 e liberação após cancelamento
    - Arquivos: `app/Actions/Bookings/CreateBooking.php`, `app/Policies/BookingPolicy.php`, `app/Http/Requests/Bookings/StoreBookingRequest.php`, `app/Http/Controllers/BookingController.php`, `app/Models/User.php`, `routes/web.php`
- [x] T2 · Página "Meus agendamentos" lista os agendamentos do aluno paginados, ordenados, sem e-mails e sem N+1
    - Teste: `tests/Feature/Bookings/MyBookingsTest` (lista agendamentos do usuário autenticado em `/meus-agendamentos`, paginação 15 por página, ordenação, isolamento de outros usuários, ausência de e-mails no payload)
    - Arquivos: `app/Http/Controllers/BookingController.php`, `routes/web.php`, `resources/js/types/bookings.ts`, `resources/js/types/index.ts`, `resources/js/lib/booking-status.ts`, `resources/js/components/bookings/booking-list.tsx`, `resources/js/pages/bookings/index.tsx`
- [x] T3 · Modal de agendamento na página da disciplina e item "Meus agendamentos" no menu lateral, conferidos com `composer ci:check` e responsividade em 375px
    - Teste: `composer ci:check` (`vp check`, `tsc --noEmit`, Pint, PHPStan e PHPUnit) e conferência do layout mobile-first (375px)
    - Arquivos: `resources/js/components/courses/book-slot-dialog.tsx`, `resources/js/components/courses/available-slot-list.tsx`, `resources/js/hooks/use-nav-space.ts`
