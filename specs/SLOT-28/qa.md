# QA · SLOT-28

Execução em 06/12/2026. Branch feature/SLOT-28-controle-presenca, empilhada sobre enhancement/SLOT-24-mobile-acessibilidade. Contas fictícias em banco SQLite descartável no Docker; testes automáticos em memória. Nenhum dado de produção foi usado para marcar presenças.

## Automatizado

- CI completo da implementação: 287 testes aprovados, 3 ignorados e 2.292 asserções. Os três ignorados dependem da funcionalidade de autenticação em dois fatores desabilitada na base.
- Build de produção aprovado antes do CI, sem reconstrução concorrente dos assets.
- RecordAttendanceTest: 9 testes de registro no término exato, correções, repetição idempotente, autorização, horário/cancelamento e preservação da avaliação anônima anterior.
- PastAttendanceTest: 4 testes da lista encerrada, privacidade, paginação estável de 15 itens, lista futura separada, estado vazio e acesso negado.
- DatabaseSeederTest: exemplos Atendido/Faltou dos dois monitores e reexecução sem duplicar nem sobrescrever a correção manual. O total esperado dos agendamentos do seed passou de 9 para 13 com os quatro exemplos novos.
- AttendanceTotalsTest: 4 testes, 125 asserções; contagem após marcar/corrigir/repetir, isolamento de turma/monitor, cancelados/futuros excluídos, zero, remoção/recondução e acesso restrito ao professor da turma.
- Os testes dos comportamentos novos começaram falhando por ausência da rota/lista/contagem. As regras de acesso do professor já existentes foram mantidas como regressão. Os testes anteriores de avaliações e turma também passaram.

## Navegador

| Fluxo                    | Resultado observado                                                                                                                                   |
| ------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| Lista encerrada          | João Silva acessou somente seus exemplos da turma T01. Alunos sem e-mail nas informações do perfil.                                                   |
| Correção                 | Beatriz passou de Faltou para Atendido e voltou para Faltou. Estado preservado após recarregar.                                                       |
| Integração com professor | Total de João passou de 1 para 2 e voltou a 1 após a correção; Marina permaneceu em zero.                                                             |
| Primeira marcação        | Monitor abriu o atendimento encerrado do Aluno como Pendente e marcou Atendido. Estado persistiu; Pendente não é uma opção habilitada para desmarcar. |
| Próximos atendimentos    | Link da lista encerrada abriu a lista futura existente, com os seis agendamentos do Monitor preservados.                                              |
| Teclado e perfil         | Seletor operado por teclado e submissão por Enter. Perfil abriu por teclado e fechou por Escape com foco em um botão.                                 |
| 375 px                   | Lista e turma legíveis, sem transbordamento horizontal nas amostras. Seletores medidos em 44 px após trocar h-11 por min-h-11.                        |
| 768/1024 px              | Reproduzido corte das ações na tabela de 768 px. Após correção, cartões mantidos até lg; em 1024 px as três tabelas couberam nos contêineres.         |

Capturas locais em outputs/sprint-4-2026-12-06/previews: presencas-375.jpg, totais-professor-375.jpg (duas presenças) e totais-professor-correcao-375.jpg (uma presença). Evidências e logs ficam fora do repositório de produto.

## Limites e entrega

- Esta é a validação de implementação, não uma revisão independente. Revisão formal por outra pessoa, publicação dos PRs e CI do GitHub ainda pendentes.
- A SLOT-24 mantém pendentes iPhone/Safari, Android/Chrome e leitores de tela em dispositivos físicos. Viewport de navegador não substitui esses testes.
- Herd/Insights indisponíveis por bloqueio do PHP no Device Guard. Nenhuma proteção desativada. Relações passaram com modo estrito; a contagem usa uma subquery agregada, sem consultas dentro de loops. Não foi feita medição de carga em produção.
- Nenhum card declarado concluído, PR publicado ou merge remoto realizado nesta execução. A apresentação SLOT-26 continua adiada conforme orientação de Marcos.

## Sincronização com salas, reservas e dashboard

A SLOT-24 foi sincronizada com develop 2be4cec no commit local ae62489, com 316 testes aprovados. Essa base foi trazida para a SLOT-28. Os quatro conflitos em rotas, navegação, DatabaseSeeder e seus testes foram conciliados preservando salas/reservas e presenças, inclusive os testes de idempotência de ambos e os 13 agendamentos de demonstração.

Build da combinação aprovado. Após recarregar os assets no navegador, Reservar sala e Presenças aparecem juntos no menu; a navegação móvel fecha o menu e abre a lista em 375 px, com controles de 44 px e marcações persistidas. A turma do professor mantém João com uma presença e Marina com zero em 375 px, sem transbordamento nas amostras. Não houve merge remoto; a integração descrita aqui é local nas branches de trabalho.

CI final da combinação aprovado: 334 testes, 3 ignorados e 2.690 asserções. Os números de 287 testes acima documentam a execução antes de atualizar a base. Revisão independente e publicação permanecem pendentes.
