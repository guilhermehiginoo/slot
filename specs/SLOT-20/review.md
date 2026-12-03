# Review · SLOT-20

Veredito: aprovado

Feito na mesma sessão que escreveu o código, porque o Guilherme pediu o card fechado de ponta a ponta. A revisão humana no PR continua obrigatória.

## Problemas

- Nenhum no código.
- Card SLOT-20 no Jira: a spec tinha três cenários a mais ("Reabrir a conversa existente", "Responder em conversa existente" e "Mensagem inválida"). Os três foram acrescentados à descrição do card em 03/12/2026, antes do código.

## Conferido

- A branch `feature/SLOT-20-mensagens-diretas` bate com o tipo História. Ela sai da branch da SLOT-23, porque o PR #26 ainda não foi mergeado, e o PR vai para a `develop`.
- Os seis cenários têm teste com `#[TestDox('Cenário: ...')]` em `tests/Feature/Conversations/`. Os testes ficaram vermelhos antes do código.
- Os cinco critérios de aceite foram cumpridos:
    - Uma conversa por par, garantida pelo `unique` e por `pairOf`.
    - Só quem está em `listedInDirectory` recebe conversa nova.
    - Os participantes respondem mesmo quando o outro deixa de ser público.
    - 403 para quem não participa, inclusive o admin.
    - Até 2000 caracteres, texto escapado pelo React, sem `dangerouslySetInnerHTML`.
    - A ordem é cronológica, com 50 mensagens por página, e a página atualiza ao enviar.
- Arquitetura:
    - Controllers finos.
    - Validação no `StoreMessageRequest`.
    - Regras nas Actions `StartConversation` e `SendMessage`. A segunda grava a mensagem e o `touch` da conversa numa transação.
    - Autorização na `ConversationPolicy`.
- Banco: chaves estrangeiras com `cascadeOnDelete`, `unique` no par, índices em `user_two_id` e em `conversation_id, id`. Factories e o `ConversationSeeder` idempotente têm teste no `DatabaseSeederTest`.
- Sem N+1: os participantes vêm por `load()` com colunas restritas, as mensagens são paginadas e as props vão montadas campo a campo. O e-mail não vai nas props.
- O frontend está em `pages/conversations/` e `components/conversations/`, com Wayfinder, sem `any` e reaproveitando `Form`, `Textarea`, `InputError` e `EmptyState`.
- `composer ci:check` verde, com 253 testes.
- O QA no navegador está registrado no `tasks.md`.
- Fora do escopo, ficaram de fora: lista de conversas e não lidas, que são da SLOT-29. O tempo real veio para esta história depois do review (R10).

## Segunda revisão (03/12/2026, antes do merge)

- O envio ficava até 30 segundos parado quando o Reverb não respondia (servidor travado ou porta bloqueada no firewall). O aviso ao Reverb agora desiste em 3 segundos (`timeout` em `config/broadcasting.php`), e a mensagem continua salva.
- A regra "perfil público" estava copiada em três lugares. A `ConversationPolicy` e o `ConversationController` agora usam a `UserPolicy::viewProfile`.
