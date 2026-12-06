# SLOT-22 · Tarefas

## Specs

- [x] Inspecionar SLOT-21, SLOT-11, autorizações e modelagem atual.
- [x] Escrever spec, plano e tarefas.
- [x] Aprovar a spec com uma pessoa do time antes de alterar código de produto.

## Banco e models

- [x] Escrever testes de relações e persistência de reservas.
- [x] Criar migration `room_reservations` com índices de conflito e agenda.
- [x] Adicionar `room_reservation_id` nullable a `slots`.
- [x] Criar `RoomReservation` com casts UTC, relações, factory e relações inversas em `Room`, `User` e `Slot`.
- [x] Formatar PHP, validar migrações e commit isolado de banco/models.

## Busca, reserva, cancelamento e concorrência

- [x] Escrever testes de autorização para professor, monitor ativo, aluno comum e outro autor.
- [x] Escrever testes de busca por período, capacidade, prédio, sala inativa, conflito e adjacência.
- [x] Escrever testes de criação futura, sala inativa, intervalo inválido, conflito e erro exato.
- [x] Implementar Requests, Policy, consulta de disponibilidade e Action transacional de criação.
- [x] Escrever testes de cancelamento, histórico preservado e bloqueio enquanto houver horário ativo.
- [x] Implementar Action transacional de cancelamento e rotas/controller.
- [x] Formatar PHP, executar testes focados e commit isolado do backend.

## Agenda semanal e integração SLOT-11

- [x] Escrever testes da agenda na semana selecionada, mudança de semana e payload sem e-mail.
- [x] Implementar página autenticada de detalhe da sala, dados semanais no fuso de Fortaleza e link na listagem SLOT-21.
- [x] Escrever testes de cobertura, propriedade, estado e recorrência na integração de horários.
- [x] Integrar reserva própria a `SaveSlot` e `SaveSlotRequest`, sem acoplar `CancelSlot`.
- [x] Formatar PHP, executar testes de integração e commit isolado da integração.

## Frontend

- [x] Implementar busca e reserva responsivas com filtros de período, capacidade e prédio.
- [x] Implementar agenda responsiva com navegação semanal e cancelamento pelo autor.
- [x] Adicionar seleção de reserva ao formulário de horário; impedir repetição com reserva selecionada.
- [x] Conferir acessibilidade, estados vazios e layout mobile-first; gerar Wayfinder.
- [ ] Validar visualmente em 375px; `http://slot.test` recusou conexão nesta sessão.
- [x] Executar build e checagem de tipos.

## Cobertura e validação final

- [x] Completar testes de feature para todos os cenários e critérios de aceite.
- [x] Executar `php vendor/laravel/pint/builds/pint --format=txt`.
- [x] Executar `npm run build`.
- [x] Executar `php artisan test`.
- [x] Executar `composer ci:check` antes do commit final.
