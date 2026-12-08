# SLOT-50 · QA da interface e mensagens em duas colunas no desktop

Card: https://slotgestao.atlassian.net/browse/SLOT-50
Tipo: Enhancement · Branch: `enhancement/SLOT-50-mensagens-desktop` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Um QA rápido da interface e, com o que apareceu, deixar as mensagens no desktop com a lista e a conversa lado a lado, sem mudar regra de negócio.

## O QA

Feito em 08/12/2026 com os dados de demonstração, como aluno, monitor, professor e admin: 40 páginas em 1440px e em 375px. Nenhuma página estoura a largura nem tem erro de JavaScript. O que incomodava:

- Mensagens no desktop: lista e conversa em páginas separadas, com metade da tela vazia; para trocar de conversa era preciso voltar à lista.
- Menu lateral: os itens perdiam o destaque nas páginas de dentro, como uma conversa aberta ou o perfil de uma pessoa.

## Regras

- R1: em telas largas (a partir de 1024px), a lista de conversas fica numa coluna à esquerda e a conversa aberta à direita, com a conversa atual destacada.
- R2: sem conversa aberta, a coluna da direita pede para escolher uma.
- R3: no desktop só o histórico rola; cabeçalho e campo de texto ficam sempre visíveis.
- R4: no celular e no tablet continua uma tela de cada vez.
- R5: o item do menu lateral fica destacado também nas páginas de dentro dele.

## Fora do escopo

- Mudanças de regra de negócio e de permissões.
- Página 403 em português (o aluno que abre `/salas-disponiveis` vê "Forbidden"): fica para outro card.
