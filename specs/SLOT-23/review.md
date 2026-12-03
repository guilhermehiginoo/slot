# Review · SLOT-23

Veredito: aprovado

Feito na mesma sessão que escreveu o código, a pedido do Guilherme, que quis o card fechado sem novas paradas. A revisão humana no PR continua obrigatória.

## Problemas

- Card SLOT-23 no Jira · faltavam os cenários "Filtrar por papel", "Busca sem termo" e "Perfil de quem não é público", que a spec tem · corrigido: os três foram acrescentados à descrição do card em 02/12/2026.

## Conferido

- A branch `feature/SLOT-23-buscar-professores-e-monitores` bate com o tipo História e sai da `develop`.
- Os sete cenários do card têm teste com `#[TestDox('Cenário: ...')]` em `tests/Feature/People/`. Os testes ficaram vermelhos antes do código (rota inexistente).
- Os quatro critérios de aceite foram cumpridos. O e-mail não vai nas props (`assertDontSee`), e o lugar do "Enviar mensagem" fica no cabeçalho do perfil.
- Validação está no `IndexPeopleRequest` e a autorização no `UserPolicy::viewProfile`, que devolve 404 e tem teste. Não há escrita, então não há Action.
- Sem N+1: as relações vêm com `with()` e `withCount()`, as listagens são paginadas de 15 em 15 e as props vão montadas campo a campo. O modo estrito não acusou nada nos testes nem no slot.test.
- A migration indexa `search_name` e preenche os usuários que já existem.
- O frontend está em `pages/people/` e `components/people/`, com URLs pelo Wayfinder, sem `any` e reaproveitando `AvailableSlotList`, `EmptyState` e `Pagination`.
- `composer ci:check` verde, com 241 testes.
- Telas conferidas no slot.test em 375px, sem rolagem horizontal, e no desktop. O Herd Insights não foi usado porque exige o Herd Pro.
- Nada fora do escopo: o botão de mensagem é da SLOT-20.
