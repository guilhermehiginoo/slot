# SLOT-28 · Controle de presença

Card: https://slotgestao.atlassian.net/browse/SLOT-28
Tipo: História · Branch: `feature/SLOT-28-controle-presenca` · Base: `enhancement/SLOT-24-mobile-acessibilidade` (PR empilhada)
Aprovado por: Marcos Souza

Confirmação nominal explícita recebida no chat em 06/12/2026, incluindo autorização para registrar o nome e continuar a implementação das duas especificações SLOT-24 e SLOT-28.

## Objetivo

Permitir que o monitor registre o comparecimento após o término do atendimento e que o professor acompanhe o total de presenças na página de sua turma.

## Regras de negócio

- R1: somente o aluno monitor dono do horário e com vínculo ativo na turma pode registrar presença. Alunos comuns, outros monitores, professores e administradores não podem alterar essa marcação.
- R2: o horário deve ter terminado (`ends_at <= agora`, `America/Fortaleza`, fuso de Natal) e não estar cancelado; o agendamento também não pode estar cancelado. Horários futuros/em andamento não podem receber marcação. O término sozinho não altera um agendamento confirmado: ele permanece pendente de marcação.
- R3: aceitar apenas `attended` (Atendido) ou `no_show` (Faltou). Permitir ao mesmo monitor corrigir uma marcação entre esses dois estados após salvar; repetir o mesmo estado não duplica nada.
- R4: manter Próximos atendimentos da SLOT-17 e acrescentar uma área paginada de atendimentos encerrados para registrar/corrigir presença, mostrando status atual, aluno, turma, horário e assunto, sem e-mail.
- R5: o professor autorizado à turma vê, para cada monitor atual, o total de agendamentos marcados como Atendido naquela turma, sem somar reservas de outra turma/monitor nem canceladas/futuras. Sem registros, mostrar zero. Não criar relatório público.
- R6: preservar o anonimato e a elegibilidade das avaliações da SLOT-33. Um agendamento confirmado já encerrado continua elegível no mês corrente mesmo antes da marcação de presença; não exigir Atendido para avaliar. Uma marcação como Faltou impede nova avaliação conforme a regra existente, mas não identifica nem apaga avaliação anônima já enviada. Preservar limite mensal e impedimento para cancelados.
- R7: preservar dados existentes; não criar tabela de presença duplicada, pois os estados já existem em BookingStatus. Atualizar seed/testes de forma idempotente e cobrir autorização, término, cancelamento e isolamento dos totais.

## Cenários

```gherkin
Cenário: Registrar presença depois do término
  Dado um agendamento confirmado de um horário encerrado do monitor ativo
  Quando ele marca Atendido
  Então o estado persiste e o professor da turma vê uma presença a mais para esse monitor

Cenário: Registrar falta e corrigir marcação
  Dado um agendamento encerrado marcado como Atendido pelo seu monitor
  Quando o monitor corrige para Faltou
  Então o status muda e o total de presenças da turma diminui em um

Cenário: Rejeitar marcação não autorizada ou prematura
  Dado um horário futuro, em andamento, cancelado ou de outro monitor
  Quando tento registrar presença
  Então a alteração é rejeitada no servidor e nenhum total muda

Cenário: Isolar totais por turma e monitor
  Dado que há presenças, faltas e cancelamentos em várias turmas
  Quando o professor abre uma de suas turmas
  Então vê apenas as presenças dos monitores daquela turma

Cenário: Preservar a avaliação antes da marcação
  Dado um agendamento confirmado encerrado neste mês elegível pela SLOT-33
  Quando o monitor ainda não marcou presença
  Então o aluno continua podendo avaliar anonimamente
  E uma falta registrada depois não apaga nem identifica a avaliação enviada
```

## Aceite

- [x] Monitor marca cada agendamento após o término como attended ou no_show.
- [x] Professor vê o total de presenças por monitor na página da turma (SLOT-9).
- [x] Estado persiste, controles funcionam em 375 px e testes de autorização/isolamento passam.

Implementação validada conforme qa.md em 06/12/2026. Revisão independente, publicação e integração ainda pendentes; estas marcações não representam conclusão do card no Jira.

## Fora do escopo

- Notificar por e-mail, exportar relatório, registrar horário de chegada ou justificar ausência.
- Professor/admin corrigirem presenças em nome do monitor; reabrir cancelamentos.
- Remover ou associar avaliações anônimas ao autor; histórico de auditoria de cada correção.

## Decisões aprovadas

- Correções Atendido ↔ Faltou são permitidas pelo próprio monitor ativo.
- O resumo usa os monitores atuais e todos os agendamentos Atendido encerrados daquele aluno monitor naquela turma, inclusive anteriores a uma eventual recondução. Remover um monitor preserva os dados, mas retira sua autorização para novas marcações; não se propõe uma nova interface de histórico de monitores removidos.
- A branch reaproveita os componentes e as correções acessíveis da SLOT-24, com commits separados e integração da base antes da SLOT-28, conforme a regra de PR empilhada do time.

## Validação da proposta em 05/12

- A interface integrada ainda não possui marcação nem totais de presença. Foram conferidas as telas do monitor e professor; a lista atual do monitor mostra somente agendamentos futuros. Por isso, a área de encerrados é necessária.
- Os estados Attended e NoShow já existem no domínio. Isso permite reaproveitar o modelo sem tabela paralela.
- A suíte atual passou com 260 testes e 3 ignorados. Isso valida a base existente; não comprova a funcionalidade proposta, que ainda será implementada com testes próprios após aprovação.
- Correção de marcações e período dos totais são decisões propostas para aprovação, não comportamentos já entregues.
