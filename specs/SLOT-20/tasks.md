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
- [x] T4 · Conferir o perfil e a conversa em 375px e no desktop, com os dados do seed.
- [x] T5 · Mensagens novas chegam em tempo real por websocket (Reverb), num canal privado da conversa.
    - Teste: `tests/Feature/Conversations/RealtimeConversationTest` (Cenários: Mensagem chega em tempo real, Canal privado)
    - Arquivos: `install:broadcasting --reverb`, `MessageSent`, `SendMessage`, `routes/channels.php`, `pages/conversations/show.tsx`
- [x] T6 · QA de tempo real com duas sessões lado a lado (375px e desktop).
- [x] T7 · Campo de mensagem fixo embaixo, rolagem até a última mensagem e Enter para enviar no computador.
    - Teste: `npm run types:check` e conferência da tela
    - Arquivos: `pages/conversations/show.tsx`, `components/conversations/message-form.tsx`, `message-list.tsx`

T2 e T3 foram para o mesmo commit: começar a conversa redireciona para a página dela, e o Wayfinder e o TypeScript só fecham com as três rotas. Os testes ficaram vermelhos antes do código.

03/12/2026, QA no slot.test com o seed, com Playwright, em 375px (com e sem toque) e 1280px:

- O botão "Enviar mensagem" no perfil do monitor reabre a conversa de demonstração.
- Mensagem com HTML aparece como texto, sem executar nada, e o campo fica vazio depois de enviar.
- Mensagem só com espaços mostra "Escreva uma mensagem." e não é enviada.
- Pedro e o admin recebem 403 na conversa dos outros.
- O monitor não vê o botão no próprio perfil, e o perfil do aluno dá 404.
- A resposta do monitor aparece à direita para ele e à esquerda para o aluno.
- Sem rolagem horizontal em 375px.

03/12/2026, QA do tempo real com o Reverb rodando, aluno em 375px e monitor em 1280px:

- A mensagem de um lado aparece no outro em cerca de 150 ms, sem recarregar, e o rascunho de quem recebe continua no campo.
- Pedro recebe 403 ao pedir acesso ao canal da conversa.
- Com o Reverb parado, o envio continua funcionando; só a atualização automática não chega.
- O campo fica colado embaixo com poucas ou muitas mensagens, a última mensagem fica visível acima dele ao abrir e ao chegar mensagem nova, e não há rolagem horizontal.
- No computador, Enter envia e Shift+Enter quebra a linha; no celular, Enter quebra a linha e o envio é pelo botão.
