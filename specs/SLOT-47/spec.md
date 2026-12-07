# SLOT-47 · Seed de demonstração quebra no MySQL da Laravel Cloud

Card: https://slotgestao.atlassian.net/browse/SLOT-47
Tipo: Bugfix · Branch: `bugfix/SLOT-47-seed-mysql` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Fazer `php artisan db:seed --force` rodar até o fim no ambiente da Laravel Cloud, que usa MySQL e instala as dependências com `composer install --no-dev`.

## O problema

- O `courses.json` tem 8 códigos com sufixo (`IMD0011.0`, `IMD0011.1`, `IMD0012.0`, `IMD0012.1`, `IMD0013.0`, `IMD0013.1`, `IMD0023.0`, `IMD0023.1`). Eles têm 9 caracteres, a coluna `courses.code` tem 7, e o MySQL recusa o insert. O SQLite não limita o tamanho de `varchar`, então os testes não pegaram.
- As factories usadas pelo seed chamam `fake()`, que vem do `fakerphp/faker`. O pacote estava em `require-dev` e não existe numa instalação `--no-dev`.

## Regras

- R1: todo código de disciplina do seed segue o formato `AAA9999`, o mesmo que o cadastro de disciplina exige.
- R2: o seed roda com as dependências instaladas com `--no-dev`.

## Verificação

- O seed completo rodou do zero e de novo, sem duplicar nada, num MySQL local.
- O seed completo rodou numa cópia do projeto instalada com `composer install --no-dev`.

## Fora do escopo

- Rodar a suíte de testes em MySQL no CI.
