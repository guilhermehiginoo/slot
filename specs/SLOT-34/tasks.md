# Tasks · SLOT-34

- [x] T1 · Extrair da SLOT-33 a gravação do recibo e da avaliação para `RecordMonitorReview`, sem mudar o comportamento
    - Teste: `tests/Feature/Monitoring/SubmitMonitorReviewTest` continua verde (refatoração)
    - Arquivos: `app/Actions/Monitoring/RecordMonitorReview.php`, `app/Actions/Monitoring/CreateMonitorReview.php`
- [x] T2 · O aluno avalia pela conversa o monitor que respondeu no mês, escolhendo uma turma dele, com o recibo mensal compartilhado
    - Teste: `tests/Feature/Monitoring/ConversationMonitorReviewTest` (Cenários: Avaliar depois de uma conversa; O monitor não respondeu; Já avaliei pelo atendimento; Só as turmas da monitora), mais 403 para quem não participa, professor e conversa com quem não é monitor
    - Arquivos: `routes/web.php`, `app/Http/Controllers/Monitoring/ConversationMonitorReviewController.php`, `app/Http/Requests/Monitoring/StoreConversationMonitorReviewRequest.php`, `app/Actions/Monitoring/CreateMonitorReviewFromConversation.php`, `app/Policies/MonitorReviewPolicy.php`, `app/Models/Conversation.php`, `app/Models/ClassMonitor.php`
- [x] T3 · A conversa diz se mostra o botão e quais turmas oferecer
    - Teste: `tests/Feature/Monitoring/ConversationMonitorReviewTest` (props `reviewableClassGroups` com e sem o botão)
    - Arquivos: `app/Http/Controllers/ConversationController.php`
- [x] T4 · Botão "Avaliar monitor" e modal na conversa, conferidos em 375px
    - Teste: `npm run types:check`, `npx vp check` e conferência no navegador
    - Arquivos: `resources/js/components/conversations/conversation-review-dialog.tsx`, `resources/js/pages/conversations/show.tsx`, `resources/js/types/conversations.ts`
- [x] T5 · Review: associar e anunciar erros de validação no formulário da conversa.
    - Reprodução: avaliação repetida exibe erro de nota sem aria-invalid, aria-describedby ou anúncio; evidência em outputs/review-prs-2026-12-06/PR33-erro-nao-associado-375.jpg.
    - Validação: avaliação repetida em 375 px marca a nota com aria-invalid=true e aria-describedby apontando para a mensagem com role=alert; os outros três campos ficam sem referência a erro e a página não tem rolagem horizontal. Build e composer ci:check aprovados (308 testes, 3 ignorados). Anúncio em leitor de tela físico ainda não conferido.
    - Arquivo: resources/js/components/conversations/conversation-review-dialog.tsx.
