# Plano · SLOT-34

## Banco

- Sem migration: usa `monitor_reviews` e `monitor_review_receipts` da SLOT-33 e `messages` da SLOT-20.
- `Conversation::otherParticipantId(User)`: o id da outra pessoa, sem carregar o usuário.
- `ClassMonitor`: scopes `currentSemester()` (turma do semestre atual) e `reviewableFor(monitorId)` (monitoria ativa no semestre atual) para a policy, as opções e a validação (R1, R2).

## Backend

| Rota                                        | Controller@método                                      | FormRequest                                        | Action                                |
| ------------------------------------------- | ------------------------------------------------------ | -------------------------------------------------- | ------------------------------------- |
| `POST /mensagens/{conversation}/avaliacoes` | `Monitoring\ConversationMonitorReviewController@store` | `Monitoring\StoreConversationMonitorReviewRequest` | `CreateMonitorReviewFromConversation` |

- Nome: `conversations.reviews.store`.
- `MonitorReviewPolicy::createFromConversation(User, Conversation)` (R1): papel aluno, participa da conversa, a outra pessoa tem monitoria ativa no semestre atual e mandou mensagem na conversa desde o início do mês em `America/Fortaleza` (convertido para UTC).
- `StoreConversationMonitorReviewRequest`: `authorize` pela policy; regras da SLOT-33 (`rating`, `comment`, `confirm_anonymity`) mais `class_group_id` `required|integer` e `Rule::in` das turmas da R2, com a mensagem da R2.
- `RecordMonitorReview::handle(User, ClassMonitor, rating, comment)`: o trecho da SLOT-33 que confere o recibo do mês, grava o recibo e a avaliação (R4, R5). Roda dentro da transação de quem chama.
- `CreateMonitorReview` (SLOT-33) passa a chamar `RecordMonitorReview`, sem mudar o resto.
- `CreateMonitorReviewFromConversation::handle(User, Conversation, int classGroupId, rating, comment)`: transação com `lockForUpdate` no aluno, confere a policy de novo, acha a monitoria ativa da outra pessoa na turma e chama `RecordMonitorReview`.

## Queries

- `ConversationController@show`: prop `reviewableClassGroups`, `null` quando a policy nega; senão a lista `{id, code, number, name}` das turmas da R2, em ordem de código e número. Uma query para a policy e uma para as turmas.
- A página recarrega `reviewableClassGroups` junto com `messages` no polling e no aviso do Reverb (R6).

## Frontend

- `types/conversations.ts`: `ReviewableClassGroup`.
- `components/conversations/conversation-review-dialog.tsx`: botão "Avaliar monitor" e modal com turma (`select`), nota, comentário e confirmação, no molde do `MonitorReviewDialog` da SLOT-33.
- `pages/conversations/show.tsx`: o botão no cabeçalho quando `reviewableClassGroups` não é nulo.
- 375px: botão de 44px no cabeçalho sem empurrar o nome para fora; modal com rolagem.

## Testes

`tests/Feature/Monitoring/ConversationMonitorReviewTest`:

| Cenário da spec                | Teste                                                       |
| ------------------------------ | ----------------------------------------------------------- |
| Avaliar depois de uma conversa | `test_student_reviews_a_monitor_who_replied_this_month`     |
| O monitor não respondeu        | `test_cannot_review_a_monitor_who_did_not_reply_this_month` |
| Já avaliei pelo atendimento    | `test_the_monthly_receipt_is_shared_with_bookings`          |
| Só as turmas da monitora       | `test_only_class_groups_the_monitor_helps_with`             |

Apoio: quem não participa, professor e conversa com quem não é monitor recebem 403; monitoria removida e turma de semestre anterior fora das opções; props da conversa com e sem o botão. `SubmitMonitorReviewTest` continua verde depois da extração.

## Riscos

- A extração mexe na Action da SLOT-33: os testes dela cobrem o comportamento antigo.
- Fuso: mensagem às 22h do último dia do mês anterior em Natal já é do mês seguinte em UTC; o teste usa esse horário.

## Correção de acessibilidade do review

Dar IDs estáveis às mensagens de erro de turma, nota, comentário e confirmação; ligar cada controle com aria-describedby quando inválido e informar aria-invalid. Anunciar as mensagens com role=alert nas instâncias de InputError deste formulário, compatível com o componente compartilhado acessível da SLOT-24. Conferir a reprodução da avaliação mensal repetida em 375 px; não alterar regras, permissões ou limite mensal.
