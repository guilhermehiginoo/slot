# Tasks · SLOT-40

- [x] T1 · Deixar o `DatabaseSeeder` idempotente.
    - Começar pelo teste em `tests/Feature/Database/DatabaseSeederTest.php` que roda o seed completo duas vezes e compara as contagens.
    - Trocar a criação dos usuários de demonstração por `firstOrCreate` pelo e-mail e rodar `composer ci:check`.
