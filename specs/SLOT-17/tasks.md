# Tasks · SLOT-17

## Passo de commit

- [x] C1 · Publicar a fatia completa de atendimentos, com consulta, tela, navegação, testes e artefatos aprovados.
- [x] C2 · Integrar a develop ea13bee, preservando a rota de avaliações da SLOT-33 e revalidando a entrega após a correção de seed da SLOT-40.

Antes da primeira publicação, os subpassos de implementação abaixo foram consolidados em C1. A resposta Inertia depende da página existente, e a navegação depende da rota e da permissão compartilhada; a publicação conjunta mantém o incremento utilizável e os testes verdes. O ciclo vermelho e verde foi executado antes desta consolidação.

## Checklist de execução

- [x] T0 · Ler o card e dependências, atualizar referências do GitHub e obter aprovação da spec por Marcos Souza.
- [x] T1 · Provar em teste vermelho o acesso e a listagem e implementar consulta autorizada e paginada.
    - Testes: UpcomingAppointmentsTest, cenários de consulta, isolamento, acesso e paginação.
    - Arquivos: BookingPolicy, Monitoring/AppointmentController, routes/web.php.
- [x] T2 · Montar a tela agrupada por dia, estado vazio, assunto ausente e perfil restrito.
    - Testes: cenários de privacidade e lista vazia, além das props dos testes de listagem.
    - Arquivos: monitoring/appointments/index.tsx, appointment-list.tsx, student-profile-dialog.tsx, types/monitoring.ts.
- [x] T3 · Integrar navegação por permissão, gerar Wayfinder e passar composer ci:check.
    - Teste: acesso de aluno monitor, ex-monitor, professor e admin e permissão compartilhada no menu.
    - Arquivos: HandleInertiaRequests, use-nav-space.ts, tipos compartilhados.
- [x] T4 · Conferir desktop e celular 375px, teclado, diálogo, textos longos e paginação; registrar evidências e preparar revisão humana.

## Situação da publicação

01/12/2026: os testes foram executados em ambiente Linux isolado no Docker. O teste vermelho foi registrado antes da implementação; os seis cenários e composer ci:check passaram. Após integrar a develop d5d0572, com SLOT-16 e SLOT-19, a suíte passou novamente: 217 testes, 3 ignorados e 1.617 verificações. Inspeção visual e de teclado concluída. Publicação do PR de rascunho autorizada por Marcos; revisão humana e merge continuam pendentes.
