# Tasks · SLOT-19

- [x] T1 · O aluno envia uma solicitação para uma turma do semestre atual, com as regras de repetida, monitor e mensagem
    - Teste: `tests/Feature/Monitoring/ApplyForMonitoringTest` (Cenários: Aluno envia uma solicitação; Solicitação repetida; Monitor não solicita), mais mensagem longa e 403 para professor, admin, outro semestre e disciplina arquivada
    - Arquivos: `routes/web.php`, `app/Http/Controllers/MonitorApplicationController.php`, `app/Http/Requests/Monitoring/ApplyForMonitoringRequest.php`, `app/Actions/Monitoring/ApplyForMonitoring.php`, `app/Policies/ClassGroupPolicy.php`
- [x] T2 · O professor aprova (o aluno vira monitor na mesma transação) ou recusa com motivo
    - Teste: `tests/Feature/Monitoring/ReviewMonitorApplicationTest` (Cenários: O professor aprova; O professor recusa), mais recusa sem motivo, solicitação já decidida, 403 para outro professor e para o aluno, e monitor removido que volta
    - Arquivos: migration `add_rejection_reason_to_monitor_applications_table`, `app/Models/MonitorApplication.php`, `routes/professor.php`, `app/Http/Controllers/Professor/MonitorApplicationController.php`, `app/Http/Requests/Professor/ReviewMonitorApplicationRequest.php`, `app/Actions/Monitoring/ReviewMonitorApplication.php`, `app/Policies/MonitorApplicationPolicy.php`
- [x] T3 · A página da disciplina diz ao aluno a situação da solicitação em cada turma e se ele pode solicitar
    - Teste: `tests/Feature/Monitoring/ApplyForMonitoringTest` e `ReviewMonitorApplicationTest` (Pendente, Aprovada e Recusada com o motivo na página da disciplina), mais `can_apply` falso para professor
    - Arquivos: `app/Http/Controllers/CourseController.php`, `tests/Feature/Courses/ShowCourseTest.php`
- [x] T4 · O seeder dá ao Aluno uma solicitação pendente e uma recusada
    - Teste: `tests/Feature/Database/DatabaseSeederTest`
    - Arquivos: `database/seeders/MonitorSeeder.php`
- [x] T5 · Telas: botão e modal no card da turma, situação da solicitação, e "Aprovar" e "Recusar" na página do professor, conferidas em 375px
    - Teste: `npm run types:check`, `npx vp check` e conferência no navegador
    - Arquivos: `resources/js/components/courses/class-group-card.tsx`, `resources/js/components/courses/apply-for-monitoring-dialog.tsx`, `resources/js/components/professor/approve-application-button.tsx`, `resources/js/components/professor/reject-application-dialog.tsx`, `resources/js/pages/professor/class-groups/show.tsx`, `resources/js/lib/application-status.ts`, `resources/js/types/`
