# Plano · SLOT-20

Spec aprovada por Guilherme Higino em 03/12/2026.

## Banco

- Migration `create_conversations_table`:
    - Colunas: `user_one_id` e `user_two_id`, ambos `foreignId()->constrained('users')->cascadeOnDelete()`, e timestamps.
    - `unique(['user_one_id', 'user_two_id'])` garante uma conversa por par (R1).
    - Índice em `user_two_id` para buscas pelo segundo participante.
- Migration `create_messages_table`:
    - Colunas: `conversation_id` (`constrained()->cascadeOnDelete()`), `user_id` (quem enviou, `constrained('users')`), `body` (`text`) e timestamps.
    - Índice em `['conversation_id', 'id']`.
- Model `Conversation`:
    - Relações `userOne`, `userTwo` e `messages`.
    - `hasParticipant(User)`, `otherParticipant(User)` e `between(User, User)` (scope que ordena os ids).
- Model `Message`: relações `conversation` e `sender`.
- `ConversationFactory`, `MessageFactory` e `ConversationSeeder` (idempotente), chamado pelo `DatabaseSeeder`. O seeder cria conversas do `student@slot.test` com o `monitor@slot.test` e com a Ana Costa.

## Backend

| Rota                                     | Controller@método              | FormRequest           | Action              | Policy                       |
| ---------------------------------------- | ------------------------------ | --------------------- | ------------------- | ---------------------------- |
| POST /pessoas/{user}/conversas           | `ConversationController@store` | —                     | `StartConversation` | `ConversationPolicy::create` |
| GET /mensagens/{conversation}            | `ConversationController@show`  | —                     | —                   | `ConversationPolicy::view`   |
| POST /mensagens/{conversation}/mensagens | `MessageController@store`      | `StoreMessageRequest` | `SendMessage`       | `ConversationPolicy::reply`  |

- `ConversationPolicy`:
    - `create(User, User $recipient)`: o destinatário não é quem envia e está em `listedInDirectory()` (R2). Nega com 403.
    - `view` e `reply`: `hasParticipant` (R3, R4).
- `StartConversation`: `firstOrCreate` pelo par ordenado. É um insert só, então dispensa transação. Se dois cliques chegarem juntos, o `unique` barra o segundo, e a Action captura a `UniqueConstraintViolationException` e devolve a conversa que já existe.
- `SendMessage`: cria a mensagem e dá `touch()` na conversa, numa transação.
- `StoreMessageRequest`: `body` obrigatório, string, até 2000 caracteres. O valor chega aparado (o middleware `TrimStrings`).
- `PersonController@show` passa a mandar `canMessage` (`can('create', [Conversation::class, $user])`).

## Tempo real (R10)

- `php artisan install:broadcasting --reverb`: instala `laravel/reverb`, `laravel-echo`, `@laravel/echo-react` e `pusher-js`, e cria `config/broadcasting.php`, `config/reverb.php`, `routes/channels.php` e as variáveis no `.env.example`.
- Evento `MessageSent` (`ShouldBroadcastNow`):
    - Canal `PrivateChannel('conversations.{id}')`, com o nome `message.sent`.
    - Payload `{id, sender_id}`: o aviso não leva o texto.
- `SendMessage` dispara o evento depois da transação, dentro de `rescue()`: com o Reverb fora do ar, a mensagem é salva e só o aviso se perde.
- Em `routes/channels.php`, o canal `conversations.{conversation}` autoriza com `ConversationPolicy::view`, ou seja, só os participantes.
- Frontend: `useEcho` do `@laravel/echo-react` na página da conversa. Ao receber o evento, faz `router.reload({ only: ['messages'] })` com `preserveScroll`, e a mensagem chega pelas mesmas regras e com o mesmo escape.
- Local: `php artisan reverb:start`, como processo do Herd. Produção: o Reverb rodando junto com o app (SLOT-25).

## Queries

- **show:**
    - A outra pessoa, com `id` e `name`, e `profile_visible` (se está em `listedInDirectory`).
    - As mensagens com `select id, user_id, body, created_at`, ordenadas por `id desc` e paginadas de 50 em 50. Na resposta, invertidas para a ordem cronológica, com `mine` e `sent_at` (ISO no fuso de Fortaleza).
    - `userOne:id,name` e `userTwo:id,name` carregados com `load()`.

## Frontend

- `types/conversations.ts`: `ConversationMessage` e `ConversationParticipant`.
- `pages/conversations/show.tsx`: cabeçalho com o nome (link para o perfil se visível), `MessageList`, link "Mensagens anteriores" (`messages.next_page_url`) e "Mensagens mais recentes" (`prev_page_url`) e `MessageForm`.
- `components/conversations/message-list.tsx`:
    - Bolhas: as minhas à direita, as da outra pessoa à esquerda.
    - Texto com `whitespace-pre-wrap break-words`, renderizado como texto do React, que escapa sozinho.
    - Horário com `formatDate`.
    - `EmptyState` quando não há mensagens.
- `components/conversations/message-form.tsx`: `<Form>` do Inertia com `Textarea` (`maxLength` 2000), `InputError`, `resetOnSuccess` e botão "Enviar" com `min-h-11`.
- Layout de chat: cabeçalho com as iniciais, mensagens agrupadas por quem enviou, campo fixo embaixo (`sticky bottom-0`) que cresce com o texto, rolagem até a última mensagem e Enter para enviar no computador.
- `pages/people/show.tsx`: botão "Enviar mensagem" (`<Form>` com POST) no contêiner de ações quando `canMessage` (R9).

## Testes

| Cenário da spec                   | Teste                                                                                                      |
| --------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| Começar uma conversa pelo perfil  | `tests/Feature/Conversations/StartConversationTest::test_starts_a_conversation_from_the_profile`           |
| Reabrir a conversa existente      | `StartConversationTest::test_reopens_the_existing_conversation_from_either_side`                           |
| Aluno não puxa conversa com aluno | `StartConversationTest::test_cannot_start_a_conversation_with_a_private_person`                            |
| Responder em conversa existente   | `tests/Feature/Conversations/SendMessageTest::test_replies_even_when_the_other_person_is_no_longer_public` |
| Privacidade                       | `tests/Feature/Conversations/ShowConversationTest::test_only_participants_can_open_or_write`               |
| Mensagem inválida                 | `SendMessageTest::test_rejects_empty_or_too_long_messages`                                                 |

Extras:

- Ordem e paginação de 50 em 50.
- Visitante vai para o login.
- `canMessage` no perfil.
- Seeder idempotente no `DatabaseSeederTest`.

## Riscos

- Corrida em dois cliques: o `unique` e a captura da exceção na Action.
- XSS: nada de `dangerouslySetInnerHTML`. O teste confere que o corpo volta cru nas props.
- Websocket depende do servidor Reverb: sem ele a conversa continua funcionando, só sem a atualização automática.
- A branch inclui os commits da SLOT-23 até o #26 ser mergeado.
