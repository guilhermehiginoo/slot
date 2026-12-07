# SLOT-25 · Dados de demonstração e deploy

Card: https://slotgestao.atlassian.net/browse/SLOT-25
Tipo: Chore · Branch: `chore/SLOT-25-dados-demonstracao-deploy` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Deixar o Slot pronto para a apresentação final: o seed abre todas as telas entregues já populadas, a `develop` está na `main` e o README mostra o que o sistema faz e com quais contas testar.

## Regras de negócio

- R1: os horários presenciais do seed ficam ligados a uma sala cadastrada (`room_id`), com o local no formato que a tela de horários grava (`<prédio> <sala>`). O horário online continua só com o local "Google Meet".
- R2: o seed cria duas reservas de sala futuras, de monitores, em salas diferentes e sem conflito entre si.
- R3: o seed cria uma conversa em que o monitor João respondeu o aluno Lucas neste mês, para o botão "Avaliar monitor" aparecer para o Lucas.
- R4: o `monitor@slot.test` tem mensagem não lida no seed, para o contador de não lidas aparecer. As mensagens do `student@slot.test` para ele já cumprem isso.
- R5: rodar o seed de novo não duplica salas, horários, reservas, conversas nem mensagens.
- R6: o README troca "Funcionalidades planejadas" por "Funcionalidades", com o que foi entregue por papel e a chave do card, e lista as contas de demonstração.

## Cenários

```gherkin
Cenário: Horários presenciais usam as salas cadastradas
  Quando rodo o seed
  Então os horários do monitor em IMD0030 T02 ficam na sala CIVT A204
  E o horário da Marina continua no Google Meet, sem sala

Cenário: Reservas de sala de demonstração
  Quando rodo o seed duas vezes
  Então existem duas reservas futuras de sala

Cenário: Conversas mostram avaliação e mensagens não lidas
  Quando rodo o seed
  Então o Lucas pode avaliar o João pela conversa
  E o monitor@slot.test tem mensagem não lida
```

## Critérios de aceite

- [ ] O seeder cria uma demonstração realista: disciplinas e turmas do BTI, professores, monitores, horários, agendamentos, as salas levantadas e algumas conversas.
- [ ] `develop` mergeada na `main` e publicada.
- [ ] Tabela de funcionalidades do README atualizada com o que foi entregue.

## Fora do escopo

- Publicação em servidor: não há workflow de deploy no repositório; a publicação é manual.
- Roteiro e slides da apresentação (SLOT-26).

## Decisões

- Salas → ficam as 4 do `database/data/rooms.csv`; não há outro levantamento (Guilherme)
- Horários e reservas → ligar horários às salas e criar 2 reservas (Guilherme)
- Conversas → avaliação pelo chat do Lucas e não lida para o monitor (Guilherme)
- Deploy → cumprido pelo merge da `develop` na `main` no PR #38; publicação manual fora do código (Guilherme)
- README → tabela por papel com a chave do card e tabela de contas de demonstração (Guilherme)

## Suposições

- Bases já populadas não são migradas: os horários existentes mantêm o local antigo até um `migrate:fresh --seed`.
