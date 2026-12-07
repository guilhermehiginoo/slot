# SLOT-39 · Agendamento de horário cancelado aparece como confirmado

Card: https://slotgestao.atlassian.net/browse/SLOT-39
Tipo: Bugfix · Branch: `bugfix/SLOT-39-cancelar-agendamentos-do-horario-cancelado` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Quando o horário de monitoria é cancelado, o aluno precisa ver sem dúvida que o atendimento dele não vai acontecer. Hoje, em alguns caminhos, o agendamento fica "Confirmado" mesmo com o horário cancelado.

## O bug

Encontrado no QA da SLOT-37, em 01/12/2026 (develop `9ccc068`, SQLite com seed).

1. Entrar como `monitor@slot.test` e cancelar o horário de IMD0030 T02 em 07/12/2026, das 14h às 16h, com agendamentos confirmados.
2. Sair e entrar como `student@slot.test`.
3. Abrir "Meus agendamentos" e localizar o mesmo atendimento.

- **Acontece:** o horário fica cancelado, mas o agendamento continua `confirmed` e a tela mostra "Confirmado".
- **Deveria:** o agendamento aparece como cancelado pelo monitor, sem perder o histórico.

Situação no `develop` de hoje: o cancelamento pelo monitor já cancela os agendamentos e avisa os alunos (entrou com a SLOT-18, depois do QA). Continuam com o defeito: a remoção do monitor da turma, que cancela os horários futuros dele mas deixa os agendamentos confirmados e não avisa ninguém, e os agendamentos que ficaram confirmados em horários cancelados antes da correção.

## Regras de negócio

- R1: todo cancelamento de horário, pelo monitor ou pela remoção do monitor da turma, muda os agendamentos `confirmed` daquele horário para `cancelled`, na mesma transação. Agendamentos `attended`, `no_show` e já cancelados não mudam.
- R2: cada aluno com agendamento cancelado assim recebe um e-mail "Horário de monitoria cancelado" (SLOT-18), uma vez só por agendamento, mesmo que o cancelamento seja repetido.
- R3: a remoção do monitor cancela só os horários futuros dele naquela turma, como hoje (SLOT-10); os agendamentos de horários passados não mudam.
- R4: os agendamentos que já estão `confirmed` em horários cancelados passam a `cancelled` uma vez, por migration.
- R5: em "Meus agendamentos", o agendamento de um horário cancelado mostra "Cancelado pelo monitor", e o cancelado pelo próprio aluno continua "Cancelado". O agendamento continua na lista (histórico).

## Cenários

```gherkin
Cenário: Monitor cancela horário com agendamentos
  Dado um horário com dois agendamentos confirmados
  Quando o monitor cancela o horário
  Então os dois agendamentos ficam cancelados
  E cada aluno recebe um e-mail de horário cancelado

Cenário: Remover o monitor cancela os agendamentos dos horários futuros
  Dado que o monitor tem um horário futuro com agendamentos confirmados e um horário passado atendido
  Quando o professor remove o monitor da turma
  Então o horário futuro e os agendamentos dele ficam cancelados
  E cada aluno desse horário recebe um e-mail uma vez
  E o agendamento do horário passado continua atendido

Cenário: Agendamentos antigos de horários cancelados
  Dado um agendamento confirmado em um horário que já estava cancelado
  Quando a correção é aplicada ao banco
  Então o agendamento fica cancelado

Cenário: O aluno vê quem cancelou
  Dado um agendamento cancelado pelo monitor e outro cancelado por mim
  Quando abro "Meus agendamentos"
  Então vejo "Cancelado pelo monitor" no primeiro e "Cancelado" no segundo
```

## Critérios de aceite

- [ ] Cancelar um horário com agendamentos atualiza os agendamentos e o rótulo, também quando o monitor é removido da turma.
- [ ] Teste de regressão para os dois caminhos de cancelamento.
- [ ] Sem e-mail duplicado ao cancelar.
- [ ] O histórico continua: nada é apagado, e nenhum atendimento cancelado aparece como confirmado, em 375px também.

## Fora do escopo

- Mudar a regra de quais horários a remoção do monitor cancela (SLOT-10).
- Avisar o monitor ou o professor por e-mail sobre os agendamentos cancelados pela remoção.

## Suposições

- "Cancelado pelo monitor" também vale quando o horário foi cancelado pela remoção do monitor: para o aluno, quem desmarcou foi a monitoria.
- A migration de correção não tem volta: não há como saber quais agendamentos estavam confirmados antes.
