# SLOT-22 · Plano

## Arquitetura

- Reutilizar `Room`, `RoomType`, `RoomPolicy`, `Slot::TIMEZONE`, `SaveSlot`, `CancelSlot`, `SlotPolicy` e as rotas/páginas existentes.
- Criar `RoomReservation` com relação `belongsTo` para `Room` e `User`; acrescentar relações correspondentes em `Room`, `User` e `Slot`.
- Criar `RoomReservationPolicy` para elegibilidade de busca/criação, visualização da agenda e cancelamento pelo autor.
- Criar `SearchAvailableRoomsRequest` e `CreateRoomReservationRequest`.
- Criar Actions `CreateRoomReservation` e `CancelRoomReservation`. Escritas e verificações de sobreposição usam transação com até três tentativas.
- Acrescentar `room_reservation_id` nullable a `slots`, preservando `room_id` e `location`.
- Acrescentar `room_reservation_id` opcional a `SaveSlotRequest` e `SaveSlot`. Validar reserva do próprio monitor, ativa e cobrindo o intervalo; preencher sala/local. Rejeitar associação com `weeks > 1`.
- Criar `RoomController@show` para agenda e `RoomReservationController@index/store/destroy` para busca, reserva e cancelamento.

## Banco

### `room_reservations`

- `id`
- `room_id`: FK para `rooms`
- `user_id`: FK para `users`
- `starts_at`, `ends_at`: `dateTime`, valores UTC
- `purpose`: string nullable, máximo 255 caracteres
- `cancelled_at`: `dateTime` nullable
- timestamps
- índice composto para conflito por sala: `room_id, cancelled_at, starts_at, ends_at`
- índice composto para agenda do autor: `user_id, cancelled_at, starts_at`

### `slots`

- Adicionar `room_reservation_id` nullable com FK `nullOnDelete`.
- Manter `room_id` nullable e `location` textual para compatibilidade e histórico.
- Reserva não será excluída fisicamente pelo fluxo da aplicação.

## Regras e autorização

- Usuário elegível: `Role::Professor` ou `Role::Student` com `monitoredClassGroups()->exists()` (relação já exclui vínculo com `removed_at`).
- Busca e criação são autorizadas pelo `RoomReservationPolicy`; aluno comum recebe 403 inclusive em endpoint de busca.
- Visualização de agenda exige usuário autenticado; `RoomPolicy::view` permite consultar salas ativas ou inativas.
- Cancelamento verifica propriedade e ausência de `Slot` ativo com aquele `room_reservation_id`, de forma transacional.
- Criar reserva bloqueia a linha de `Room` com `lockForUpdate`, verifica sala ativa, futuro, intervalo e sobreposição, depois grava. Em SQLite, que não aplica `FOR UPDATE`, manter transação com tentativas e tratar conflito sob serialização de escrita sem expor exceções SQL.
- Comparar datas no banco em UTC e formatar props para apresentação em `America/Fortaleza`.
- `SaveSlot` mantém o cancelamento de `Slot` independente; `CancelSlot` não modifica a reserva.

## Rotas

Sob `auth` e `verified`:

- `GET /salas-disponiveis` → `room-reservations.index`
- `POST /reservas-de-salas` → `room-reservations.store`
- `DELETE /reservas-de-salas/{roomReservation}` → `room-reservations.destroy`
- `GET /salas/{room}` → `rooms.show`
- Na listagem administrativa `/admin/salas`, adicionar link para `rooms.show`.
- Na gestão existente de horários, fornecer reservas futuras ativas do monitor para o formulário.

## Frontend

- `resources/js/pages/room-reservations/index.tsx`: filtros de intervalo, capacidade e prédio; resultados reserváveis e estado vazio.
- `resources/js/pages/rooms/show.tsx`: cabeçalho da sala, navegação semana anterior/atual/próxima e lista cronológica responsiva; nome do responsável e cancelamento apenas do autor quando permitido.
- `resources/js/pages/admin/rooms/index.tsx`: link para detalhe semanal da sala.
- `resources/js/components/monitoring/slot-form.tsx`: seletor de reserva própria compatível com o período, preenchimento do local, desativação da repetição enquanto houver reserva selecionada e manutenção do local livre quando não selecionada.
- Gerar URLs exclusivamente por Wayfinder e não expor e-mail, IDs sensíveis ou dados de autenticação nas props.

## Testes

- `tests/Feature/RoomReservations/RoomReservationTest.php`: papéis, criação, autorização, validação, conflito e cancelamento.
- `tests/Feature/RoomReservations/SearchAvailableRoomsTest.php`: prédio, capacidade, estado ativo e conflitos.
- `tests/Feature/RoomReservations/RoomScheduleTest.php`: semana selecionada, fuso, responsável sem e-mail e ações de cancelamento.
- Atualizar `tests/Feature/Monitoring/ManageSlotsTest.php`: vínculo de reserva, validação de cobertura/propriedade, recorrência incompatível e independência do cancelamento.
- Usar `RefreshDatabase`, factories e `#[TestDox('Cenário: ...')]`.
- Desenvolver em TDD: cada cenário de feature tem teste vermelho antes da implementação correspondente. Validar também Pint, build, PHPStan e suíte completa.
