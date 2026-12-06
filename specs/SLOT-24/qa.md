# QA · SLOT-24

Execução em 05 e 06/12/2026. Base e5aeca7, branch enhancement/SLOT-24-mobile-acessibilidade. Contas fictícias em SQLite descartável no Docker; banco em memória nos testes automáticos.

## Automatizado

- A etapa de idioma passou com 269 testes, 3 ignorados e 2.010 asserções; os ignorados dependem de autenticação em dois fatores desabilitada.
- PortugueseValidationTest contém 9 casos: primeiro falharam com inglês/idioma HTML incorreto e passaram após a correção. Abrange locale pt_BR e en legado, credenciais, data final, confirmação de senha, idioma do documento e confirmações de perfil/senha por HTTP.
- Build de produção passou. O CI final, incluindo o fechamento do menu da conta, passou com 269 testes, 3 ignorados e 2.010 asserções.
- PHPUnit comprova respostas do servidor. Não comprova foco, toque ou leitura de uma interface React.

## Navegador

| Papel / fluxo          | Resultado observado                                                                                                                                                                                                              |
| ---------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Acesso/conta           | Login e configurações em português, documento pt-BR, erros associados, campo inválido indicado. Perfil, Aparência e Segurança inspecionados em 375 px. Nenhuma senha alterada ou conta excluída pelo navegador.                  |
| Aluno / busca          | Busca IMD0030 por Enter; Tab com foco visível e Enter abre o resultado.                                                                                                                                                          |
| Aluno / agendamento    | Escape retorna ao botão de origem; Fechar mede 44 × 44 px. Agendamento com assunto de 500 caracteres sem espaços persistiu por teclado e reduziu a vaga de 4 para 3.                                                             |
| Aluno / chat           | Shift+Enter insere quebra; Enter envia uma única mensagem, preserva as duas linhas e limpa o campo. Espaços são rejeitados em português com erro associado ao textarea.                                                          |
| Monitor / atendimentos | Listagem em desktop e 375 px, incluindo assuntos de 500 caracteres. Perfil abre por teclado e Escape retorna ao botão Ver perfil do aluno.                                                                                       |
| Monitor / horário      | Data final anterior ao início rejeitada em português, com referência ends_at-error. Diálogo com rolagem interna, entre 40,6 e 771,4 px numa altura de 812 px; Escape retorna a Publicar horário. Nenhum horário inválido criado. |
| Professor / turma      | Tabela em desktop e cartões móveis. Convites e solicitações legíveis; diálogo Convidar aluno fecha por Escape e retorna ao acionador. Nenhum convite enviado no teste.                                                           |
| Admin / disciplina     | Tabela em desktop e cartões móveis. Duplicidade IMD0030 rejeitada em português, com code-hint e code-error associados. Escape retorna a Nova disciplina. Nenhuma disciplina duplicada criada.                                    |
| Menu móvel             | Links principais fecham o menu. Foi reproduzido e corrigido o caminho Configurações no menu da conta; após clicar, a página abre com o menu fechado.                                                                             |

Não houve transbordamento horizontal nas amostras inspecionadas de 375 px. Isso não certifica todos os estados, combinações de dados ou navegadores. Capturas e registros ficam em outputs/sprint-4-2026-12-05 e outputs/sprint-4-2026-12-06, fora do repositório de produto.

## Pendências de aceite

- iPhone físico / Safari: não executado.
- Android físico / Chrome: não executado; Marcos informou ter apenas iPhone disponível.
- VoiceOver/TalkBack reais não executados. A presença dos atributos acessíveis não equivale à leitura no aparelho.
- WebSocket não iniciado neste ambiente; chat conferido com atualização periódica. Regras de mensagens/canais cobertas pelos testes existentes.
- Revisão formal por outra pessoa e publicação de PR continuam pendentes. Não declarar SLOT-24 concluída enquanto o aceite físico faltar.

O Herd permaneceu bloqueado pelo Device Guard; nenhuma proteção foi desativada. O servidor de QA é acessível apenas em 127.0.0.1:8765 e não pode ser aberto diretamente no iPhone.
