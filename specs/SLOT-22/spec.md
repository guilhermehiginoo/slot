# SLOT-22 · Reservar sala

Card: https://slotgestao.atlassian.net/browse/SLOT-22
Tipo: História · Branch: `feature/SLOT-22-reservar-sala` · Base: `develop`
Aprovado por: Renan Avelino

## Objetivo

Permitir que professores e alunos que atuam como monitores encontrem salas livres, reservem um intervalo e consultem a agenda semanal da sala. A publicação de horários de monitoria pode usar uma reserva do próprio monitor como local, sem acoplar o cancelamento do horário ao cancelamento da reserva.

## Integração com SLOT-21 e SLOT-11

- O catálogo `rooms` de SLOT-21 é a fonte de prédio, capacidade, nome e situação ativa. Não existe enum de prédio: `building` é texto cadastrado no catálogo. O enum `RoomType` não é necessário para a busca desta história.
- SLOT-21 atualmente tem apenas a listagem/CRUD administrativa de salas. Esta história acrescenta a página `/salas/{room}` com a agenda semanal e liga a listagem administrativa a ela.
- SLOT-11 mantém `Slot::TIMEZONE = 'America/Fortaleza'`, persiste `starts_at` e `ends_at` em UTC e permite recorrência semanal. `slots.room_id` e `slots.location` já existem e devem ser mantidos.
- Uma reserva escolhida como local é associada por `slots.room_reservation_id`, além de preencher `room_id` e `location`. Reserva e horário têm ciclos independentes: cancelar um horário não cancela sua reserva.
- Uma reserva corresponde a um único intervalo. Ela não pode ser selecionada em uma série de horários semanais; a repetição fica indisponível enquanto a reserva estiver selecionada.

## Regras de negócio

- R1: somente usuário autenticado e verificado com papel `Professor`, ou estudante vinculado como monitor ativo a pelo menos uma turma em `class_monitor`, pode buscar e reservar salas. Um estudante comum recebe 403 ao tentar qualquer uma dessas operações.
- R2: a busca exige início, fim e capacidade mínima, e aceita prédio opcional. Os horários informados são locais de `America/Fortaleza`; início deve ser futuro e anterior ao fim.
- R3: a busca retorna apenas salas ativas do SLOT-21 que atendem ao prédio escolhido, quando informado, à capacidade mínima e não possuem reserva não cancelada que se sobreponha ao intervalo.
- R4: intervalos são semiabertos `[início, fim)`: reservas adjacentes são permitidas. Há conflito quando `reservation.starts_at < ends_at` e `reservation.ends_at > starts_at`.
- R5: reserva armazena sala, autor, início e fim UTC, finalidade opcional e `cancelled_at` nulo enquanto ativa. Criar uma reserva exige sala ativa, intervalo futuro válido e ausência de conflito.
- R6: operações concorrentes de reserva da mesma sala serializam a verificação de conflito e a gravação. Um conflito retorna erro de validação, nunca uma `QueryException` não tratada. A mensagem é `A {prédio} {nome} já está reservada neste horário`, por exemplo `A CIVT A204 já está reservada neste horário`.
- R7: somente o autor pode cancelar sua reserva. O cancelamento preserva o registro. Enquanto houver horário de monitoria ativo associado à reserva, o cancelamento é bloqueado; após cancelar o horário, o autor pode cancelar a reserva.
- R8: usuários autenticados podem consultar uma sala e a agenda semanal, inclusive se a sala estiver inativa. Uma sala inativa não aparece na busca nem pode receber novas reservas.
- R9: agenda mostra apenas reservas não canceladas que se sobrepõem à semana selecionada, em ordem cronológica local. Semana começa na segunda-feira em `America/Fortaleza`; navegação permite semana anterior, atual e próxima.
- R10: agenda expõe somente nome do responsável e dados necessários à reserva; nunca e-mail ou dados sensíveis. O autor pode cancelar a própria reserva pela agenda quando não houver horário ativo associado.
- R11: ao criar ou editar horário de monitoria, o monitor pode selecionar apenas uma reserva ativa própria que cubra integralmente o intervalo do horário. A reserva preenche `room_id` e `location` com a sala associada. O backend valida novamente propriedade, estado e cobertura.
- R12: se nenhum `room_reservation_id` for informado, SLOT-11 mantém o comportamento atual de local texto livre/link e recorrência semanal. Cancelar o horário nunca altera `room_reservations.cancelled_at`.
- R13: telas e interações funcionam em 375px.

## Cenários

```gherkin
Cenário: Professor reserva uma sala livre
  Dado que sou professor e a sala CIVT A204 está ativa e livre
  Quando reservo a sala na terça das 14:00 às 15:00
  Então a reserva é criada com os horários armazenados em UTC

Cenário: Monitor reserva uma sala livre
  Dado que sou aluno monitor ativo de uma turma e a sala está livre
  Quando reservo um intervalo futuro válido
  Então a reserva fica associada a mim

Cenário: Aluno comum não pode buscar nem reservar
  Dado que sou aluno sem vínculo ativo como monitor
  Quando tento buscar salas ou criar uma reserva
  Então recebo HTTP 403

Cenário: Reservas sobrepostas entram em conflito
  Dado que CIVT A204 está reservada das 14:00 às 15:00
  Quando tento reservá-la das 14:30 às 15:30
  Então vejo “A CIVT A204 já está reservada neste horário”

Cenário: Reservas adjacentes são permitidas
  Dado que CIVT A204 está reservada das 14:00 às 15:00
  Quando tento reservá-la das 15:00 às 16:00
  Então a reserva é criada

Cenário: Encontrar sala livre
  Dado que busco terça das 14:00 às 15:00 para 10 pessoas no CIVT
  E há salas inativas, menores, reservadas ou de outro prédio
  Quando faço a busca
  Então recebo somente salas ativas do CIVT com capacidade mínima 10 e sem conflito

Cenário: Consultar agenda semanal
  Dado que há reservas não canceladas na semana da sala
  Quando abro a página da sala naquela semana
  Então vejo dia, horário local e nome do responsável sem e-mail

Cenário: Autor cancela sua reserva
  Dado que criei uma reserva sem horário ativo associado
  Quando a cancelo pela agenda
  Então ela deixa de bloquear a busca e seu registro permanece

Cenário: Outro usuário não cancela a reserva
  Dado que outro usuário criou a reserva
  Quando tento cancelá-la
  Então recebo HTTP 403

Cenário: Reserva vinculada a horário ativo não pode ser cancelada
  Dado que minha reserva está associada a um horário de monitoria ativo
  Quando tento cancelá-la
  Então recebo erro de validação e a reserva permanece ativa

Cenário: Usar reserva como local de monitoria
  Dado que tenho uma reserva ativa que cobre o horário escolhido
  Quando publico um horário de monitoria único usando essa reserva
  Então o horário referencia a reserva e mostra a sala como local

Cenário: Reserva não pode ser usada em série semanal
  Dado que selecionei uma reserva para o local
  Quando tento publicar várias ocorrências semanais
  Então a repetição não pode ser enviada e o servidor rejeita a combinação

Cenário: Cancelar horário mantém a reserva
  Dado que um horário ativo referencia uma reserva minha
  Quando cancelo o horário
  Então o horário é cancelado e a reserva continua ativa
```

## Critérios de aceite

- [ ] Professores e monitores ativos buscam e reservam; aluno comum recebe 403.
- [ ] Busca filtra sala ativa, prédio, capacidade e sobreposição de reservas.
- [ ] Reserva valida intervalo, sala ativa e conflitos sob controle de concorrência.
- [ ] Autor cancela preservando histórico; usuário diferente recebe 403; horário ativo vinculado bloqueia cancelamento.
- [ ] Página de sala mostra agenda semanal, navegação de semanas e nome do responsável sem e-mail.
- [ ] Lista administrativa de salas contém acesso ao detalhe semanal.
- [ ] Horário de monitoria pode usar reserva própria que cobre integralmente o período; recorrência fica incompatível com reserva.
- [ ] Cancelamento de horário não cancela a reserva.
- [ ] Testes de feature cobrem cada cenário, incluindo sobreposição, adjacência e acesso.
- [ ] Páginas de busca, sala e monitoria são utilizáveis em 375px.

## Fora do escopo

- Reservas recorrentes ou uma reserva para cada ocorrência de uma série semanal.
- Aprovação de reserva por administrador, cobrança ou integração com calendário externo.
- Exclusão física de reserva ou sala.
- Busca por tipo de sala.
