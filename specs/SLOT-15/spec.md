# SLOT-15 · Aluno agenda um horário

Card: https://slotgestao.atlassian.net/browse/SLOT-15
Tipo: História · Branch: `feature/SLOT-15-agendar-horario` · Base: `develop`
Aprovado por: Renan

## Objetivo

O aluno encontra os horários disponíveis na página da disciplina (SLOT-14) e precisa agendar uma vaga informando opcionalmente o assunto da sua dúvida, para que o monitor saiba o que preparar e as vagas sejam atualizadas com segurança.

## Regras de negócio

- R1: Todo usuário autenticado e verificado pode agendar um horário disponível, exceto em disciplina arquivada (que retorna 404).
- R2: O agendamento grava o horário (`slot_id`), o aluno (`user_id`), o assunto opcional (`subject`, até 500 caracteres) e o status (`confirmed | cancelled | attended | no_show`), iniciando como `confirmed`.
- R3: A checagem de vagas e a criação do agendamento rodam dentro de `DB::transaction` com `lockForUpdate` na linha do horário (e no usuário, para evitar corrida em agendamentos simultâneos). Se não houver vaga (`activeBookings >= capacity`), o sistema recusa com erro de validação: `"Este horário está lotado"`.
- R4: Só é possível agendar horários futuros (`starts_at > now()`) e não cancelados (`cancelled_at === null`).
- R5: O monitor do horário (`monitor_id === user_id`) não pode agendá-lo; a tentativa é recusada com erro de validação: `"Você não pode agendar o seu próprio horário"`.
- R6: Um aluno pode ter no máximo um agendamento ativo (`status != 'cancelled'`) por horário e não pode ter outro agendamento ativo sobreposto no mesmo intervalo (`starts_at < novo.ends_at` e `ends_at > novo.starts_at`, considerando apenas slots não cancelados `whereNull('cancelled_at')`). Horários adjacentes são permitidos. Em conflito ou duplicidade, o sistema recusa com erro de validação: `"Você já tem um agendamento neste horário"`.
- R7: Na página da disciplina (`/disciplinas/<CÓDIGO>`), o botão `"Agendar"` permanece visível sempre que `remaining_seats > 0` (oculto apenas quando lotado). Ao clicar, abre-se um modal com resumo do horário, campo opcional de assunto (até 500 caracteres) e exibição direta dos erros de validação 422 retornados pelo backend.
- R8: O payload de `CourseController::show()` permanece inalterado (sem expor dados sensíveis ou e-mails de usuários).
- R9: Ao confirmar, as vagas restantes do horário diminuem em 1 na lista e o agendamento aparece na página dedicada `"Meus agendamentos"` (`/meus-agendamentos`), acessível pelo menu lateral.
- R10: A página `"Meus agendamentos"` lista apenas os agendamentos do usuário logado, ordenados pelo início do horário, paginados de 15 em 15, mostrando disciplina, turma, monitor, data e hora no fuso de Natal (`America/Fortaleza`), local, assunto (quando houver) e status em português. Nenhum e-mail é exibido ou enviado no payload.

## Cenários

```gherkin
Cenário: Agendar um horário
  Dado um horário com vagas
  Quando agendo com o assunto "Ponteiros em C"
  Então o agendamento aparece em "Meus agendamentos"
  E as vagas restantes diminuem em uma

Cenário: Disputa pela última vaga
  Dado um horário com 1 vaga
  Quando dois alunos agendam ao mesmo tempo
  Então só um agendamento é confirmado
  E o outro aluno vê "Este horário está lotado"

Cenário: Agendar o próprio horário
  Dado que sou o monitor do horário
  Quando tento agendá-lo
  Então vejo "Você não pode agendar o seu próprio horário"

Cenário: Agendamento em conflito
  Dado que já tenho um agendamento que se sobrepõe a este horário
  Quando tento agendá-lo
  Então vejo "Você já tem um agendamento neste horário"
```

## Critérios de aceite

- [ ] O agendamento guarda horário, aluno, assunto (opcional, até 500 caracteres) e status (`confirmed | cancelled | attended | no_show`).
- [ ] A checagem de vagas roda dentro de uma transação com lock na linha.
- [ ] Um aluno tem no máximo um agendamento ativo por horário (e não pode agendar horários sobrepostos).
- [ ] O monitor do horário não pode agendar o próprio horário.
- [ ] A tela de disciplina permite agendar quando há vagas e a página "Meus agendamentos" exibe os agendamentos do usuário em desktop e mobile (375px).

## Fora do escopo

- Alterar o dashboard (`/visao-geral`) com resumo de agendamentos.
- Cancelar agendamento (SLOT-16).
- Lista de atendimentos do monitor (SLOT-17) e notificações por e-mail (SLOT-18).

## Decisões

- "Meus agendamentos" fica em uma página dedicada (`/meus-agendamentos`) no menu lateral, sem alterar `DashboardController` ou `pages/dashboard.tsx` neste card. (Renan)
- O botão `"Agendar"` fica visível sempre que `remaining_seats > 0`, inclusive para próprio horário ou horário em conflito, para que o modal exiba diretamente as mensagens 422 do backend. (Renan)
- A checagem de conflito em `CreateBooking` filtra `whereNull('cancelled_at')` no slot do agendamento existente. (Renan)
- O payload de `CourseController::show()` é preservado sem alterações. (Renan)

## Suposições

- O botão `"Meus agendamentos"` no menu lateral é exibido para alunos e também disponível para professores/admins na barra lateral, já que qualquer usuário autenticado pode buscar disciplinas e agendar horários.
- Os status de agendamento aparecem na tela em português: `Confirmado`, `Cancelado`, `Atendido` e `Faltou`.
- Em `"Meus agendamentos"`, os agendamentos são ordenados dos mais próximos/futuros ou mais recentes (`starts_at` ascendente para manter consistência com agendamentos de monitoria ou descendente — adotado `starts_at` descendente para histórico completo ou ascendente; aqui ordenamos por `slots.starts_at` descendente com `bookings.id` descendente, ou `starts_at` ascendente; adotamos `slots.starts_at` ascendente para próximos primeiro, mantendo todos visíveis na paginação de 15 em 15).
