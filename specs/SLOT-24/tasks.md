# Tasks · SLOT-24

- [x] T1 · Exibir validações e autenticação em português.
    - Teste primeiro: `tests/Feature/Accessibility/PortugueseValidationTest.php`, Cenário: Validação compreensível; credenciais inválidas, data final e confirmação de senha.
    - Arquivos: `lang/`, `config/app.php`, `.env.example`.
- [x] T2 · Associar erros aos campos e anunciar mensagens.
    - Teste primeiro: reproduções documentadas de login, chat e disciplina duplicada em `outputs/sprint-4-2026-12-05/validacao-previa-SLOT-24-SLOT-28.md`.
    - Arquivos: `components/input-error.tsx`, formulários integrados de auth/settings/admin/courses/bookings/professor e chat.
- [x] T3 · Corrigir foco, diálogos e navegação móvel.
    - Teste primeiro: Escape perde foco no agendamento/admin e menu permanece aberto após navegar; Cenário: Fluxo por teclado.
    - Arquivos: `components/ui/dialog.tsx`, `components/nav-main.tsx`, `components/app-sidebar.tsx`, `components/password-input.tsx`.
- [x] T4 · Revisar textos visíveis e acessíveis.
    - Teste primeiro: capturas e inspeção prévias mostram login, conta e Close em inglês.
    - Arquivos: `pages/auth/`, `pages/settings/`, `layouts/settings/`, componentes compartilhados.
- [ ] T5 · Conferir desktop e 375 px e registrar pendências físicas.
    - Testes: Cenários Tela pequena e conteúdo longo e Evidência de dispositivo real; repetir roteiro dos quatro papéis, foco e erros, executar CI e build.
    - Evidências: `outputs/sprint-4-2026-12-05/`; iPhone e Android físicos só recebem aceite após execução real.
    - Navegador: amostra dos quatro papéis conferida em desktop/375 px em 06/12; correção do caminho Configurações no menu móvel da conta incluída. Ver `qa.md`.
    - Pendente: Safari/iPhone e Chrome/Android físicos, com evidência por aparelho.

- [x] T6 · Sincronizar a develop atualizada e conferir salas, reservas e dashboard.
    - Teste primeiro: conferir os novos formulários e seus erros no navegador em 375 px; corrigir associações e alvos de toque que falharem, preservando as regras dos cards integrados.
    - Arquivos: formulários de salas, reserva e horário, navegação e QA; integrar a develop antes da SLOT-28, conforme regra de PR empilhada.

As provas de interface usam o navegador; não substituir por testes PHP que leem o código-fonte React. T5 permanece pendente se faltar aparelho. A apresentação SLOT-26 fica adiada até o sistema concluído e validado.
