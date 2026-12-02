# Tasks · SLOT-23

- [x] T1 · A busca de pessoas lista professores e monitores do semestre, ignorando acento e maiúsculas, com filtro por papel.
    - Teste: `tests/Feature/People/SearchPeopleTest` (Cenários: Buscar um monitor, Filtrar por papel, Busca sem termo, Alunos que não são monitores)
    - Arquivos: migration `add_search_name_to_users_table`, `User`, `ClassGroup`, `IndexPeopleRequest`, `PersonController@index`, `routes/web.php`, `pages/people/index.tsx`, `components/people/person-result-list.tsx`, `types/people.ts`
- [x] T2 · O perfil mostra as turmas e, para monitores, os próximos horários agendáveis. Quem não é público recebe 404.
    - Teste: `tests/Feature/People/PersonProfileTest` (Cenários: Perfil do monitor, Perfil do professor, Perfil de quem não é público)
    - Arquivos: `UserPolicy::viewProfile`, `PersonController@show`, `pages/people/show.tsx`, `available-slot-list.tsx`
- [x] T3 · "Buscar pessoas" entra no menu dos três espaços.
    - Teste: `npm run types:check` e conferência da tela
    - Arquivos: `hooks/use-nav-space.ts`
- [x] T4 · Conferir a busca e o perfil em 375px e no desktop, com os dados do seed.

T1 e T2 foram para o mesmo commit: a lista da busca linka para o perfil, e o Wayfinder e o TypeScript só fecham com as duas rotas. Os testes de cada uma ficaram vermelhos antes da implementação.

02/12/2026: busca, filtro por papel, busca vazia e perfil do monitor conferidos no slot.test com os dados do seed, em 375px (sem rolagem horizontal) e no desktop.
