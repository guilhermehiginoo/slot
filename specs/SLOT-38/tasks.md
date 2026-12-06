# Tasks · SLOT-38

- [x] T1 · Reproduzir o bug e recusar no servidor a edição de horário com agendamento ativo, mantendo a edição sem agendamentos
    - Teste: `tests/Feature/Monitoring/EditBookedSlotTest` (Cenários: Horário com agendamentos não pode ser editado; Data e local também ficam bloqueados; Horário só com agendamentos cancelados continua editável)
    - Arquivos: `app/Actions/Monitoring/SaveSlot.php`
- [x] T2 · "Meus horários" só oferece "Editar" sem agendamento e mostra "Com agendamentos", conferido em 375px
    - Teste: `tests/Feature/Monitoring/EditBookedSlotTest` (Cenário: A tela não oferece editar horário agendado), `npm run types:check` e conferência no navegador
    - Arquivos: `app/Http/Controllers/Monitoring/SlotController.php`, `resources/js/components/monitoring/slot-form.tsx`, `resources/js/pages/monitoring/slots/index.tsx`
