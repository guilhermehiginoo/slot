# Plano · SLOT-40

## Backend

- No `DatabaseSeeder`, trocar o `factory()->create()` dos três usuários de demonstração por `firstOrCreate` pelo e-mail, usando os atributos da factory (`raw()`) só na criação.

## Testes

| Cenário              | Cobertura                                                                                                   |
| -------------------- | ----------------------------------------------------------------------------------------------------------- |
| Rodar o seed de novo | O seed completo roda duas vezes sem erro, e a contagem de cada tabela populada é a mesma depois da segunda. |
