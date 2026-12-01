# Plano · SLOT-17

Spec aprovada por Marcos Souza em 01/12/2026.

## Banco

Reaproveitar Booking, Slot, User e class_monitor. Nenhuma migration ou model novo. Booking já possui as relações student e slot e Slot fornece o fuso de Natal.

## Backend

| Rota                         | Controller                             | Policy                      |
| ---------------------------- | -------------------------------------- | --------------------------- |
| GET /monitorias/atendimentos | Monitoring/AppointmentController@index | BookingPolicy::viewUpcoming |

- Autorizar aluno com vínculo ativo, sem conceder acesso por papel administrativo (R1).
- Consultar bookings confirmados, com slot ativo e futuro do usuário autenticado e vínculo ativo na turma (R2).
- Selecionar campos usados na página e carregar student, slot e slot.classGroup.course antecipadamente (R5).
- Ordenar pelo início, nome do aluno e id; paginar em 15 registros (R3, R4).
- Enviar somente nome e papel no perfil restrito; nenhum e-mail ou credencial (R5).
- Compartilhar permissão específica de atendimentos com o menu, separada da permissão de gerenciar horários.

## Frontend

- Página monitoring/appointments/index com título, texto curto, estado vazio, lista e Pagination.
- Componente appointment-list agrupa os registros da página por data local; mostra hora, disciplina, turma, local, aluno e assunto (R3, R4).
- Componente student-profile-dialog reutiliza Dialog do projeto, com título, descrição e botão de fechar; sem ação de conversa até SLOT-20 (R5, R6).
- Menu em use-nav-space inclui Atendimentos apenas com a permissão específica (R7).
- Props tipadas em types/monitoring.ts; links obtidos pelo Wayfinder.
- Layout em cards, min-w-0 e quebra de textos longos; áreas de toque min-h-11. Conferir desktop e 375px (R7).

## Testes

Arquivo tests/Feature/Monitoring/UpcomingAppointmentsTest.php.

| Cenário da spec                                                  | Teste                                                     |
| ---------------------------------------------------------------- | --------------------------------------------------------- |
| Monitor consulta seus próximos atendimentos                      | test_monitor_sees_own_upcoming_appointments_ordered       |
| Dados de outros monitores e atendimentos inválidos ficam ocultos | test_invalid_and_other_monitors_appointments_are_excluded |
| Perfil do aluno respeita a privacidade                           | test_student_profiles_never_expose_private_fields         |
| Quem não é monitor não acessa a lista                            | test_only_verified_active_student_monitors_can_access     |
| Lista vazia e assunto ausente                                    | test_empty_list_and_missing_subject_are_supported         |
| Muitos agendamentos são paginados sem perder a ordenação         | test_appointments_are_paginated_and_stably_ordered        |

Verificar data próxima da meia-noite em UTC, duas turmas, mais de um aluno no mesmo horário e revogação de vínculo. Testes usam RefreshDatabase e fixtures próprias.

## Riscos

- O PHP do Herd está bloqueado pelo Windows e slot.test não resolve. Primeiro liberar execução em ambiente aprovado, depois registrar o teste vermelho antes de escrever produto.
- Wayfinder precisa do PHP; os módulos gerados locais estão desatualizados. Gerar pelo comando oficial, sem criar stubs para fazer o TypeScript passar.
- Um dia pode continuar na página seguinte; mostrar o título do dia em ambas as páginas.
- Chat, presença, cancelamento e perfil público continuam fora do escopo.
