# SLOT-21 · Tasks

- [ ] Criar migration de `rooms` e migration de integração `room_id` em turmas e horários.
- [ ] Criar enum `RoomType`, model `Room`, factory e seeder idempotente.
- [ ] Criar `RoomPolicy` e restringir todas as operações administrativas ao admin.
- [ ] Criar `SaveRoomRequest` e Actions de criar, atualizar, desativar e reativar.
- [ ] Criar testes vermelhos do CRUD e das regras de ativação.
- [ ] Implementar `RoomController` e rota `/admin/salas`.
- [ ] Implementar listagem paginada com filtros por prédio e tipo.
- [ ] Implementar a página React responsiva e os modais de CRUD.
- [ ] Criar parser e testes do contrato completo do CSV.
- [ ] Criar `RoomImportRequest`, Action transacional e rotas de prévia/confirmação.
- [ ] Implementar relatório de linhas, resumo e confirmação explícita.
- [ ] Implementar reimportação idempotente por chave normalizada.
- [ ] Integrar `room_id` às requisições e formulários de turmas.
- [ ] Integrar `room_id` às requisições e formulários de horários.
- [ ] Garantir que sala desativada some das opções novas e permanece no histórico.
- [ ] Criar testes de feature de CRUD, filtros, importação e desativação.
- [ ] Rodar Pint, build do frontend e testes automatizados.
