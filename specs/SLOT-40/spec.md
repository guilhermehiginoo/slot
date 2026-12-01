# SLOT-40 · Rodar o seed duas vezes quebra com e-mail duplicado

Card: https://slotgestao.atlassian.net/browse/SLOT-40
Tipo: Bugfix · Branch: `bugfix/SLOT-40-seed-idempotente` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Permitir rodar `php artisan db:seed` num banco já populado sem erro e sem duplicar dados, como o AGENTS.md exige de todo seeder.

## Regras de negócio

- O `DatabaseSeeder` encontra o admin, o professor e o aluno de demonstração pelo e-mail e só os cria quando não existem.
- Rodar o seed de novo não altera nem duplica usuários, disciplinas, turmas, monitorias, horários, agendamentos ou avaliações.

## Cenários

```gherkin
Cenário: Rodar o seed de novo
  Dado que o banco já foi populado com o seed
  Quando rodo o seed de novo
  Então ele termina sem erro
  E não duplica nenhum usuário nem nenhum dado de demonstração
```

## Fora do escopo

- Mudar os dados de demonstração ou os seeders filhos, que já são idempotentes.
