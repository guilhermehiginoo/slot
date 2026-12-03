# Tasks · SLOT-20

- [x] T1 · Conversas e mensagens existem no banco, com factories e um seeder idempotente de demonstração.
    - Teste: `tests/Feature/Database/DatabaseSeederTest::test_seeder_creates_demo_conversations`
    - Arquivos: migrations, `Conversation`, `Message`, factories, `ConversationSeeder`, `DatabaseSeeder`
- [x] T2 · Começar uma conversa pelo perfil cria ou reabre a conversa e só vale para quem é público.
    - Teste: `tests/Feature/Conversations/StartConversationTest` (Cenários: Começar uma conversa pelo perfil, Reabrir a conversa existente, Aluno não puxa conversa com aluno)
    - Arquivos: `ConversationPolicy`, `StartConversation`, `ConversationController@store`, `PersonController@show`, `pages/people/show.tsx`, rotas
- [x] T3 · A página da conversa mostra as mensagens e envia uma nova, só para os participantes.
    - Teste: `tests/Feature/Conversations/ShowConversationTest` e `SendMessageTest` (Cenários: Privacidade, Responder em conversa existente, Mensagem inválida)
    - Arquivos: `ConversationController@show`, `MessageController@store`, `StoreMessageRequest`, `SendMessage`, `pages/conversations/show.tsx`, `components/conversations/*`, `types/conversations.ts`
- [ ] T4 · Conferir o perfil e a conversa em 375px e no desktop, com os dados do seed.

T2 e T3 foram para o mesmo commit: começar a conversa redireciona para a página dela, e o Wayfinder e o TypeScript só fecham com as três rotas. Os testes ficaram vermelhos antes do código.
