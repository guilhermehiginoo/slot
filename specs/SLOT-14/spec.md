# SLOT-14 · Aluno vê os horários disponíveis

Card: https://slotgestao.atlassian.net/browse/SLOT-14
Tipo: História · Branch: `feature/SLOT-14-horarios-disponiveis` · Base: `develop`
Aprovado por:

## Objetivo

O aluno chega à disciplina pela busca (SLOT-13) e precisa ver, ali mesmo, quando e onde há monitoria e se ainda tem vaga, para escolher um horário. Este card mostra os horários; agendar é a SLOT-15.

## Regras de negócio

- R1: a página da disciplina (`/disciplinas/<CÓDIGO>`) ganha a seção "Horários disponíveis", para todo usuário logado, como a própria página.
- R2: só aparecem horários não cancelados, que começam depois de agora, de turmas da disciplina no semestre atual (`SLOT_CURRENT_SEMESTER`). Horários de todas as turmas aparecem juntos.
- R3: a ordem é pelo início, do mais próximo para o mais distante.
- R4: cada horário mostra o nome do monitor, o número da turma, o dia e a hora de início e fim, o local e as vagas restantes ("3 de 5 vagas"). Datas e horas no fuso de Natal (`America/Fortaleza`), o mesmo da SLOT-11.
- R5: vagas restantes = capacidade menos os agendamentos não cancelados. Sem vaga, o horário aparece como "Lotado" no lugar das vagas.
- R6: filtro por período com dois campos de data opcionais, "De" e "Até", no fuso de Natal e com os dias inteiros incluídos. "Até" antes de "De" mostra "A data final deve ser igual ou posterior à inicial."; data inválida mostra "Informe uma data válida.". O botão "Limpar" volta para todos os horários.
- R7: a lista é paginada de 15 em 15 ("Exibindo X–Y de Z horários") e mantém o filtro ao trocar de página.
- R8: nenhum e-mail aparece nos horários.
- R9: o seeder cria agendamentos de exemplo, com um horário de IMD0030 lotado, sem duplicar ao rodar de novo.

## Cenários

```gherkin
Cenário: Horários na página da disciplina
  Dado que IMD0030 T01 e T02 têm monitores com horários disponíveis
  Quando abro IMD0030 pela busca
  Então vejo os horários das duas turmas, em ordem de início

Cenário: Horários lotados
  Dado um horário com 2 vagas e 2 agendamentos
  Então ele aparece como "Lotado" e não pode ser agendado

Cenário: Só horários futuros e ativos do semestre atual
  Dado um horário passado, um cancelado e um de uma turma de 2026.1
  Quando abro IMD0030
  Então não vejo nenhum deles

Cenário: Filtrar por período
  Dado horários em 02/12 e em 10/12
  Quando filtro de 01/12 até 05/12
  Então vejo só o horário de 02/12
```

## Tela

- Seção "Horários disponíveis" abaixo das turmas, com os campos "De" e "Até", o botão "Filtrar" e, com algum filtro, "Limpar".
- Desktop: tabela com Monitor, Turma, Data e hora ("ter., 02/12/2026 · 16:00–18:00"), Local e Vagas.
- Celular (375px): um card por horário com as mesmas informações e os campos do filtro empilhados.
- Vazio: "Nenhum horário disponível" e "Os monitores ainda não publicaram horários para este período.".

## Critérios de aceite

- [ ] A lista mostra o nome do monitor, a turma, data e hora, o local e as vagas restantes.
- [ ] Só aparecem horários futuros, não cancelados, de turmas do semestre atual.
- [ ] Filtro por período; lista paginada.
- [ ] A tela funciona com 375px de largura.

## Fora do escopo

- O botão "Agendar", "Meus agendamentos" e as regras de agendamento (SLOT-15).
- Cancelar agendamento (SLOT-16) e a lista de atendimentos do monitor (SLOT-17).

## Decisões

- O cenário "Horários lotados" precisa de agendamentos, que são da SLOT-15. Este card cria a tabela `bookings` com as colunas do backlog (horário, aluno, assunto e status), só para leitura, como a SLOT-9 fez com os convites. A SLOT-15 usa a tabela e cria o agendamento. (Claude)
- "Não pode ser agendado": não existe botão de agendar neste card. A lista entrega as vagas restantes (0 no horário lotado), e a SLOT-15 esconde o botão e recusa o agendamento sem vaga. (Claude)

## Suposições

- Filtro por período em datas ("De" e "Até"), e não em atalhos como "esta semana": cobre qualquer período e cabe em dois campos.
- O monitor também vê os próprios horários na lista; a SLOT-15 impede que ele agende o próprio horário.
- Os agendamentos `attended` e `no_show` contam como ocupando vaga; na prática só existem depois que o horário passou.
- O "só um agendamento ativo por aluno e horário" fica para a SLOT-15, que cria os agendamentos.
