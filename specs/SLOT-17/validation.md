# Validação · SLOT-17

Data: 01/12/2026. Base inicial: develop `9ccc068`. Integrações: develop `d5d0572`, com SLOT-16 e SLOT-19, e develop `ea13bee`, com SLOT-33 e SLOT-40.

## Ambiente

O PHP do Herd é bloqueado pela política de integridade do Windows. Foi iniciado um contêiner local com imagens oficiais de PHP 8.5.13, Node 22 e Composer. Banco de demonstração separado em `/tmp/slot-qa.sqlite`, servidor publicado somente em `127.0.0.1:8765`. Os testes usam SQLite em memória, `APP_ENV=testing`, sessão e correio em array. O banco original não foi apagado.

## TDD e verificações

- Vermelho: seis cenários executados antes de implementar a rota; todos falharam com 404 por ausência da funcionalidade.
- Verde: seis cenários aprovados, 115 assertions. Cobrem ordenação, fuso na virada do dia UTC, isolamento por monitor, vínculo removido, cancelamentos, permissão, verificação do e-mail, dados mínimos do perfil, lista vazia e paginação.
- `npm run build`: aprovado; Wayfinder gerado pelo comando oficial.
- `composer ci:check`: aprovado. Frontend, TypeScript, Pint e PHPStan sem erros; 198 testes passaram, 3 ignorados pela configuração existente, com 1.454 verificações. A execução anterior encontrou o limite padrão de 128 MB do contêiner; o ambiente de QA usa 512 MB.
- Após integrar SLOT-16 e SLOT-19: `composer ci:check` aprovado novamente, com 217 testes passando, 3 ignorados e 1.617 verificações. Os conflitos de imports na policy e nas rotas foram resolvidos preservando as funcionalidades do time.
- Após abrir o PR #24, a develop recebeu SLOT-33 e SLOT-40. O conflito em routes/web.php foi resolvido preservando as rotas de atendimentos e avaliações. Novo `composer ci:check` aprovado: 227 testes passaram, 3 ignorados e 1.679 verificações.

## Conferência visual e teclado

- Desktop 1280px: próximos atendimentos agrupados por dia, alunos, assunto, turma, local e horários exibidos; perfil sem e-mail.
- Celular 375px: largura do documento 360px com viewport de 375px; sem rolagem horizontal. Botões Ver perfil com 44px de altura.
- Perfil: abre por Enter, recebe foco no botão Fechar e devolve o foco ao acionador ao fechar com Escape.
- Assunto ausente: mensagem Assunto não informado conferida na página.
- Refinamentos após inspeção: margem do diálogo mobile e área de toque do X de 44 × 44px; capitalização natural da data. Novo build e inspeção final aprovados.
- Dados sintéticos: 16 agendamentos, nome e local longos e assunto de 500 caracteres. Largura do documento 360px em viewport de 375px; segunda página exibindo somente o 16º atendimento.
- Estado vazio conferido após aceitar convite de monitoria com student@slot.test: item Atendimentos apareceu no menu e a página mostrou Nenhum próximo atendimento.

## Limites da entrega

PR de rascunho publicado por marcostomazz: https://github.com/guilhermehiginoo/slot/pull/24. O Jira reconheceu automaticamente a branch, o commit e o PR, e a SLOT-17 foi movida para Revisando PR. Revisão humana e merge ainda são necessários. Esta conferência não equivale a revisão independente por outro integrante do time.
