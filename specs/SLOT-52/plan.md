# Plano · SLOT-52

## Filtros

- `Course`: relação `currentClassGroups()` e scopes `withMonitors()` e `withOpenSlots()`; contagens por subquery (`monitors_count` com `count(distinct)`, `open_slots_count`).
- `IndexCoursesRequest` valida `filter` (`all`, `with_monitors`, `with_slots`); sem filtro, o padrão vem do papel.
- `CourseController@index` aplica o scope do filtro e devolve `filters.filter`.
- Tela: `ToggleGroup` com os três filtros acima da lista e a contagem no `CourseResultList`.

## Mensagens

- Migration: `messages.edited_at` e `messages.deleted_at` (sem `SoftDeletes`, porque a mensagem apagada continua na conversa).
- `MessagePolicy` (`update`, `delete`): autor, participante e mensagem não apagada.
- Actions `EditMessage` e `DeleteMessage`; evento `MessageUpdated` (`message.updated`) no canal da conversa.
- `MessageController@update` e `@destroy`, rotas aninhadas com `scopeBindings`; `UpdateMessageRequest`.
- `ConversationController`: `edited_at` e `deleted` nas mensagens e "Mensagem apagada" na prévia.
- Tela: menu "⋯" nas próprias mensagens, edição inline, diálogo de confirmação para apagar e tooltip com a data da edição.
