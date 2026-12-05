# SLOT-45 · Aceitar PR empilhada no CI

Card: https://slotgestao.atlassian.net/browse/SLOT-45

Tipo: Chore · Branch: `chore/SLOT-45-pr-empilhada` · Base: `develop`

Aprovado por: Guilherme Higino

## Objetivo

Permitir que a PR de um card que depende de outro ainda fora da `develop` aponte para a branch desse outro card (PR empilhada), com o check de branch verde e os testes rodando.

## Regras

- R1: o `branch-name` aceita como destino uma branch de card: `feature/`, `enhancement/`, `bugfix/` ou `chore/` seguida da chave (`SLOT-N`) e da descrição opcional.
- R2: numa PR empilhada, a origem também precisa seguir o padrão de branch e não pode ser `hotfix/*`, que sempre vai para a `main`.
- R3: as regras para `main` e `develop` não mudam.
- R4: qualquer outro destino continua recusado.
- R5: o `tests` roda nas PRs para `main`, `develop` e branches de card.

## Cenários

```gherkin
Cenário: PR empilhada é aceita
  Dado uma PR de feature/SLOT-22-reservar-sala para feature/SLOT-21-cadastro-salas
  Quando o workflow branch-name roda
  Então o check passa

Cenário: PR empilhada roda os testes
  Dado uma PR cujo destino é a branch de outro card
  Quando ela é aberta ou atualizada
  Então o workflow tests roda composer ci:check

Cenário: Destino fora do padrão continua recusado
  Dado uma PR para uma branch que não é main, develop nem branch de card
  Quando o workflow branch-name roda
  Então o check falha

Cenário: Hotfix não entra em PR empilhada
  Dado uma PR de hotfix/* para a branch de outro card
  Quando o workflow branch-name roda
  Então o check falha
```

## Critérios de aceite

- [ ] O `branch-name` aceita como destino uma branch de card, se a origem também seguir o padrão e não for `hotfix/*`.
- [ ] As regras atuais para `main` e `develop` continuam iguais.
- [ ] O `tests` roda nas PRs para essas branches de card, além de `main` e `develop`.
- [ ] O AGENTS.md explica quando e como abrir uma PR empilhada.

## Fora do escopo

- Trocar a base da PR empilhada para a `develop` automaticamente depois do merge da base.
