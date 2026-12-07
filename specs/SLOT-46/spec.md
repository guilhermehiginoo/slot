# SLOT-46 · QA da Sprint 4 e ajustes de interface

Card: https://slotgestao.atlassian.net/browse/SLOT-46
Tipo: Enhancement · Branch: `enhancement/SLOT-46-qa-ajustes-interface` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Percorrer as telas entregues até a Sprint 4 com os dados de demonstração, em 375px e em 1280px, e corrigir o que atrapalha o uso ou a apresentação, sem mudar regra de negócio.

## O QA

Feito em 07/12/2026, com `migrate:fresh --seed`, como aluno, monitor, aluno com conversa (Lucas), professor e admin: 37 páginas em cada largura. Um script conferiu estouro horizontal, controles sobrepostos e texto cortado; as telas suspeitas foram vistas em print.

- Nenhuma página estoura a largura nem tem botões sobrepostos.
- "Meus horários" no desktop: "Editar" e "Cancelar" ficavam um embaixo do outro e as linhas ficavam altas e desiguais.
- "Meus horários": horário que já terminou aparecia como "Publicado" e oferecia "Cancelar".
- Menu do professor: "Reservar sala" aparecia duas vezes, em "Espaço do professor" e em um "Espaço do monitor" só com esse item.
- Seed: o horário encerrado da avaliação tinha minutos quebrados (12:06–14:06).

## Regras

- R1: em "Meus horários", horário que já terminou mostra "Encerrado" e não oferece "Editar" nem "Cancelar".
- R2: no desktop, as ações de cada horário ficam na mesma linha.
- R3: um item do menu aparece uma vez só; o "Espaço do monitor" só aparece se tiver item que não está no grupo do papel.
- R4: o horário encerrado do seed começa e termina em hora cheia.

## Fora do escopo

- Testes em aparelho físico.
- Mudanças de regra no servidor: cancelar horário continua como está.
