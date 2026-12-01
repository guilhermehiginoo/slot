# Plano · SLOT-19

## Banco

- Migration `add_rejection_reason_to_monitor_applications_table`: `string('rejection_reason', 500)->nullable()`.
- `MonitorApplication`: `rejection_reason` no fillable e no `@property`.
- `ClassGroup::monitorApplications()` (da SLOT-9) carrega só as solicitações do usuário logado na página da disciplina.
- Sem `unique` parcial: como nos convites (SLOT-10), a regra de uma pendente por aluno e turma fica no FormRequest e é conferida de novo dentro da transação da Action.
- `MonitorSeeder` (R10): o helper `apply` aceita status e motivo; o Aluno ganha uma pendente em IMD0030 T01 e uma recusada em IMD0030 T02.

## Backend

| Rota                                                 | Controller@método                               | FormRequest                                 | Action                     |
| ---------------------------------------------------- | ----------------------------------------------- | ------------------------------------------- | -------------------------- |
| `POST /turmas/{classGroup}/solicitacoes`             | `MonitorApplicationController@store`            | `Monitoring\ApplyForMonitoringRequest`      | `ApplyForMonitoring`       |
| `PATCH /professor/solicitacoes/{monitorApplication}` | `Professor\MonitorApplicationController@update` | `Professor\ReviewMonitorApplicationRequest` | `ReviewMonitorApplication` |

- Nomes: `class-groups.applications.store` e `professor.applications.update`.
- `ClassGroupPolicy::applyForMonitoring(User, ClassGroup)`: papel aluno, turma do semestre atual e disciplina não arquivada (R1).
- `MonitorApplicationPolicy::review(User, MonitorApplication)`: `manageMonitors` da turma (R9), como o `revoke` dos convites.
- `ApplyForMonitoringRequest`: `authorize` pela policy; `message` `nullable|string|max:500`; `after()` confere monitor ativo e pendente repetida (R3).
- `ReviewMonitorApplicationRequest`: `status` só `approved` ou `rejected`; `rejection_reason` `required_if:status,rejected|nullable|string|max:500` (R7).
- `ApplyForMonitoring::handle(User, ClassGroup, ?string)`: transação com `lockForUpdate` no usuário, confere a pendente de novo e cria.
- `ReviewMonitorApplication::handle(User $professor, MonitorApplication, status, ?reason)`: transação; pega a solicitação pendente com `lockForUpdate` ou lança "Esta solicitação não está mais pendente." (R8); grava o status e o motivo; aprovada faz `upsert` em `class_monitor` com `appointed_by`, `appointed_at` e `removed_at` nulo (R6), como o aceite de convite.

## Queries

- `CourseController@show`: cada turma ganha `is_monitor` (dos `monitors` já carregados), `application` (a última solicitação do usuário, `status` e `rejection_reason`, com `with` limitado ao usuário logado) e `can_apply` (papel aluno, não é monitor e sem pendente). Uma query a mais, sem N+1.
- Página da turma do professor: sem mudança de query.

## Frontend

- `types/monitoring.ts`: `MonitorApplicationStatus`. `types/courses.ts`: `CourseClassGroup` com `is_monitor`, `can_apply` e `application`.
- `lib/application-status.ts`: rótulos "Pendente", "Aprovada", "Recusada".
- `components/courses/class-group-card.tsx`: situação da solicitação (R4) e o botão.
- `components/courses/apply-for-monitoring-dialog.tsx`: modal com `Textarea` e `InputError` de `message` e `application`.
- `components/professor/approve-application-button.tsx` e `components/professor/reject-application-dialog.tsx`, usados como `action` das linhas de "Solicitações pendentes".
- Depois das rotas: `php artisan wayfinder:generate --with-form`.
- 375px: botões com 44px, modal com os botões empilhados.

## Testes

| Cenário da spec             | Teste                                                                        |
| --------------------------- | ---------------------------------------------------------------------------- |
| Aluno envia uma solicitação | `ApplyForMonitoringTest::test_student_applies_and_professors_see_it`         |
| Solicitação repetida        | `ApplyForMonitoringTest::test_only_one_pending_application_per_class_group`  |
| Monitor não solicita        | `ApplyForMonitoringTest::test_monitors_cannot_apply`                         |
| O professor aprova          | `ReviewMonitorApplicationTest::test_approving_makes_the_student_a_monitor`   |
| O professor recusa          | `ReviewMonitorApplicationTest::test_rejecting_requires_and_shows_the_reason` |

Apoio: mensagem acima de 500; professor, admin, turma de outro semestre e disciplina arquivada recebem 403; recusar sem motivo; revisar solicitação já decidida; outro professor e o próprio aluno recebem 403; monitor removido volta ao ser aprovado; `can_apply` falso para professor e com pendente. `DatabaseSeederTest`: solicitações do Aluno.

## Riscos

- Duas solicitações ao mesmo tempo: a Action trava o usuário e confere de novo dentro da transação.
- `DatabaseSeederTest` conta 4 solicitações no `MonitorSeeder`; o passo do seeder atualiza para 6.
