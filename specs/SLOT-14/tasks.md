# Tasks · SLOT-14

- [x] T1 · A página da disciplina lista os horários futuros e ativos das turmas do semestre atual, em ordem de início, de 15 em 15
    - Teste: `tests/Feature/Courses/AvailableSlotsTest` (Cenários: Horários na página da disciplina; Só horários futuros e ativos do semestre atual), mais 15 por página e nenhum e-mail
    - Arquivos: `app/Models/Slot.php`, `database/factories/SlotFactory.php`, `app/Http/Controllers/CourseController.php`
- [x] T2 · Cada horário mostra as vagas restantes, descontando os agendamentos não cancelados
    - Teste: `tests/Feature/Courses/AvailableSlotsTest` (Cenário: Horários lotados)
    - Arquivos: migration `create_bookings_table`, `app/Enums/BookingStatus.php`, `app/Models/Booking.php`, `database/factories/BookingFactory.php`, `app/Models/Slot.php`, `app/Http/Controllers/CourseController.php`
- [x] T3 · Filtro por período no fuso de Natal, com validação das datas
    - Teste: `tests/Feature/Courses/AvailableSlotsTest` (Cenário: Filtrar por período), mais datas inválidas, filtro mantido na paginação e disciplina arquivada em 404
    - Arquivos: `app/Http/Requests/Courses/ShowCourseRequest.php`, `app/Models/Slot.php`, `app/Http/Controllers/CourseController.php`
- [x] T4 · O seeder cria agendamentos de exemplo, com um horário de IMD0030 lotado, sem duplicar
    - Teste: `tests/Feature/Database/DatabaseSeederTest` (agendamentos e rodar duas vezes)
    - Arquivos: `database/seeders/BookingSeeder.php`, `database/seeders/DatabaseSeeder.php`
- [ ] T5 · Seção "Horários disponíveis" na página da disciplina, com filtro, lista, paginação e estado vazio, conferida em 375px
    - Teste: `npm run types:check`, `npx vp check` e conferência no navegador em 375px e no desktop
    - Arquivos: `resources/js/pages/courses/show.tsx`, `resources/js/components/courses/available-slot-list.tsx`, `resources/js/components/courses/slot-period-filter.tsx`, `resources/js/types/courses.ts`, `resources/js/lib/dates.ts`
