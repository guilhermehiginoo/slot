# Tasks · SLOT-39

- [x] T1 · Reproduzir o bug da remoção do monitor e cancelar os agendamentos dos horários futuros pelo `CancelSlot`, com um e-mail por aluno
    - Teste: `tests/Feature/Bookings/CancelledSlotBookingsTest` (Cenários: Monitor cancela horário com agendamentos; Remover o monitor cancela os agendamentos dos horários futuros)
    - Arquivos: `app/Actions/Monitoring/RemoveClassMonitor.php`
- [ ] T2 · Corrigir no banco os agendamentos confirmados de horários já cancelados
    - Teste: `tests/Feature/Bookings/CancelledSlotBookingsTest` (Cenário: Agendamentos antigos de horários cancelados)
    - Arquivos: migration `cancel_confirmed_bookings_of_cancelled_slots`
- [ ] T3 · "Meus agendamentos" mostra "Cancelado pelo monitor", conferido em 375px
    - Teste: `tests/Feature/Bookings/CancelledSlotBookingsTest` (Cenário: O aluno vê quem cancelou), `npm run types:check` e conferência no navegador
    - Arquivos: `resources/js/lib/booking-status.ts`, `resources/js/components/bookings/booking-list.tsx`
