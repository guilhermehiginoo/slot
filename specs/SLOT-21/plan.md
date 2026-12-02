# SLOT-21 · Plano

## Arquitetura

- Criar `Room` com fábrica e seeder demonstrativo.
- Criar migration `rooms` e migrations de integração que adicionam `room_id` nullable com `nullOnDelete` em `class_groups` e `slots`.
- Usar chave estrangeira não automática em `foreignId('room_id')->nullable()->constrained()->nullOnDelete()`.
- Preservar `location` textual em `slots`; `room_id` identifica opcionalmente a sala. Histórico continua legível via `room_id` e não é perdido na desativação.
- Criar enum `RoomType` em `app/Enums/` para os quatro tipos aceitos.
- Criar `RoomPolicy` com todos os métodos administrativos restritos a `Role::Admin`.
- Criar `SaveRoomRequest`, `RoomImportRequest` e `RoomImportConfirmRequest`, conforme a operação.
- Criar Actions:
    - `CreateRoom`
    - `UpdateRoom`
    - `DeactivateRoom`
    - `ActivateRoom`
    - `ImportRooms`
- Escritas da importação usam `DB::transaction()`.

## Banco

### rooms

- `building`: string(100), index
- `floor`: small integer
- `name`: string(100)
- `type`: enum textual index
- `capacity`: unsigned integer
- `is_active`: boolean, default true
- timestamps
- índice único em `building, name`
- índices em `building`, `type`

O banco não consegue normalizar acentos. A normalização final é feita em uma camada PHP antes da consulta e da gravação. A integridade SQLite continua protegida pela unicidade física dos valores normalizados gravados.

### class_groups

- adicionar `room_id` nullable e FK para `rooms`

### slots

- adicionar `room_id` nullable e FK para `rooms`
- manter `location` por compatibilidade e histórico, preenchido com o nome da sala ou texto/link legado

## Rotas

- `Route::resource('salas', RoomController::class)->only(['index','store','update'])->names('rooms')->parameters(['salas'=>'room'])`
- ação de desativação/reativação via controllers separados ou subrotas resourceful adicionais dentro de `Admin/RoomController`.
- `POST /admin/salas/importacao` para pré-validação
- `POST /admin/salas/importacao/confirmar` para importação confirmada
- Todas sob auth, verificação e autorização do admin.

## Importação

- Ler cabeçalho e todas as linhas em memória antes de qualquer banco.
- Aceitar separador `;` como padrão e `,` como fallback descrito pela spec.
- Usar `RoomCsvParser` para normalização Unicode, remoção de BOM, trim, acentos e duplicatas.
- O parser retorna linhas válidas, erros numerados e resumo.
- `ImportRooms` recebe uma coleção pré-validada.
- Sem confirmação e com erros: não chama a Action de escrita.
- Com confirmação: escreve apenas linhas válidas dentro de transação.
- Reimportação usa chave normalizada para procurar o registro existente e atualiza apenas campos modificados.

## Controller

- `RoomController@index`: autoriza `viewAny`, aplica filtros, eager loading não necessário e pagina.
- `store`/`update`: FormRequest, Action e toast.
- `destroy` não existe; desativação é ação específica.
- `importPreview` valida o arquivo e devolve Inertia flash ou props.
- `importConfirmed` exige token/flag explícita e executa a Action.

## Frontend

- Página `pages/admin/rooms/index.tsx`.
- Modal ou componentes específicos para criar/editar/desativar.
- Página ou modal para upload de CSV com seleção de arquivo, relatório por linha e botão de confirmação separado.
- Filtros por prédio e tipo no topo, empilhados em 375px.
- Reutilizar componentes shadcn existentes.
- Tipos em `types/admin.ts` ou `types/rooms.ts`.
- URLs somente por Wayfinder.
- Incluir sala ativa nas props de `ClassGroupController` e `Monitoring\SlotController`; histórico inclui sala mesmo inativa.
- O campo da turma é opcional; o campo do horário oferece salas ativas e mantém texto online/livre apenas como fallback legado? A regra operacional da SLOT-11 pode migrar o local para sala selecionada sem remover compatibilidade textual.

## Integração

- `ClassGroup` recebe relação `room(): BelongsTo<Room, $this>`.
- `Slot` recebe relação `room(): BelongsTo<Room, $this>`.
- Requests de turma incluem `room_id` nullable, regra `exists:rooms,id` e opção ativa no banco.
- Request de horário inclui `room_id` nullable; se informado, exige sala ativa e pode sincronizar `location` com o nome da sala.
- Em edição de registro histórico com sala desativada, incluir o valor atual nas opções do select como opção inativa desabilitada ou selected preservada.

## Testes

- `tests/Feature/Admin/RoomTest.php`
- `tests/Feature/Admin/RoomImportTest.php`
- Cenários em teste com `#[TestDox('Cenário: ...')]`
- Testes para normalização, duplicidade no arquivo, duplicidade no banco, capacidade, ausentes, tipo, confirmação, reimportação e transação.
- Testes de integração em suites SLOT-8 e SLOT-11 para opções ativas e preservação histórica.
