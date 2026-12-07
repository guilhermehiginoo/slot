# Plano · SLOT-28

## Banco

R7: reaproveitar Booking.status e BookingStatus. Sem tabela de presença paralela e sem alterar avaliações/recibos. Reaproveitar índices de agendamento/turma/monitor. A inspeção das migrations identificou que os índices de horários cobrem início, mas não término: acrescentar índice composto monitor_id/cancelled_at/ends_at para a nova consulta de encerrados, conforme a regra de indexação do AGENTS.md.

## Backend

| Rota                                 | Controller                             | FormRequest                        | Action                      | Policy                   |
| ------------------------------------ | -------------------------------------- | ---------------------------------- | --------------------------- | ------------------------ |
| GET monitorias/presencas             | Monitoring/AttendanceController@index  | Request                            | —                           | Booking.viewUpcoming     |
| PATCH monitorias/presencas/{booking} | Monitoring/AttendanceController@update | Monitoring/RecordAttendanceRequest | Monitoring/RecordAttendance | Booking.recordAttendance |

- R1: Policy exige Student, propriedade do horário e vínculo ativo na turma; FormRequest autoriza antes de validar e Controller também usa Gate.
- R2 e R3: RecordAttendance executa transação, relê horário/agendamento com lock e reautoriza. Rejeita cancelados, futuros e em andamento; aceita somente Attended/NoShow. Repetição idempotente e correções entre ambos permitidas; nunca desmarca para Confirmed.
- R6: a Action não toca avaliações/recibos. Manter a elegibilidade existente, inclusive Confirmed encerrado no mês corrente. Registrar NoShow bloqueia uma nova avaliação sem identificar/apagar avaliações anteriores.
- R3: confirmação em português após salvar; falhas de negócio sob a chave status para erro próximo ao campo.

## Queries

- R4: lista encerrada com join de slots e 15 agendamentos por página, apenas horários do monitor ativo e não cancelados, término menor/igual ao momento atual e estados Confirmed/Attended/NoShow. Usar o índice de monitor/cancelamento/término e o índice existente bookings(slot_id,status). Ordenar por término decrescente e id para estabilidade. Eager loading de aluno, horário, turma e disciplina; props mínimas sem e-mail. A lista futura da SLOT-17 permanece separada.
- R5: ClassMonitor.withAttendanceCount usa subquery de contagem correlacionada por user_id e class_group_id, somando apenas BookingStatus.Attended em horários encerrados/não cancelados. Aplicar na consulta existente dos monitores atuais do professor, sem query em loop. Campo attendance_count com zero quando não houver registros. Não alterar o limiar de anonimato das avaliações.
- R7: AttendanceSeeder acrescenta exemplos encerrados dos monitores já existentes. Chaves estáveis para execução repetida não duplicar dados. Testar a idempotência com o seed completo.

## Frontend

- pages/monitoring/attendance/index.tsx: área de encerrados, estado vazio e paginação.
- components/monitoring/attendance-card.tsx: aluno, disciplina/turma, horário, local, assunto, estado e formulário por agendamento. Select com Pendente, Atendido e Faltou; Pendente apenas indica a ausência de marcação, sem ser um valor aceito no servidor. Botão Salvar, processamento/erros por item.
- R4: link Presenças no espaço do monitor, usando a permissão já existente canViewAppointments; rotas via Wayfinder. Reaproveitar perfil do aluno, Button, InputError, Select e Pagination corrigidos na SLOT-24.
- R5: acrescentar coluna/detalhe Presenças em PeopleSection da turma e attendance_count no tipo ClassMonitor. Manter avaliações e ações existentes.
- Na conferência com a nova coluna, a tabela cortou ações em 768 px. PeopleSection mantém cartões até o breakpoint lg (1024 px), preservando tabela nas larguras maiores.
- R7: cartões e ações utilizáveis em 375 px, textos longos quebráveis, rótulos exclusivos, erro associado ao Select e alvo de toque de 44 px.

## Testes

| Cenário                                       | Testes                                                                                                                                       |
| --------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| Registrar presença depois do término          | RecordAttendanceTest: status persiste no limite exato do término; AttendanceTotalsTest: professor vê contagem atualizada.                    |
| Registrar falta e corrigir marcação           | RecordAttendanceTest: correção e repetição; AttendanceTotalsTest: total diminui, sem duplicar.                                               |
| Rejeitar marcação não autorizada ou prematura | RecordAttendanceTest: visitante, aluno, outro monitor, professor/admin, vínculo removido, futuro/em andamento, cancelados e status inválido. |
| Isolar totais por turma e monitor             | AttendanceTotalsTest: múltiplos monitores/turmas, zero, cancelados/futuros e acesso negado ao professor alheio.                              |
| Preservar a avaliação antes da marcação       | RecordAttendanceTest: avaliar Confirmed encerrado, marcar NoShow depois e preservar avaliação/recibo anônimos.                               |
| Lista encerrada e dados de demonstração       | PastAttendanceTest: filtro, privacidade, paginação; DatabaseSeederTest: exemplos e execução repetida.                                        |

## Riscos

- O estado é por agendamento, não por horário nem pelo número de vagas. A contagem não soma faltas, pendentes ou reserva de sala.
- Monitores removidos perdem acesso; dados anteriores permanecem. Totais dos monitores atuais incluem seu histórico na mesma turma, inclusive reconduções, conforme spec.
- A branch é empilhada na SLOT-24 para reaproveitar UI acessível. Não declarar merge na develop nem revisão humana sem execução real.
