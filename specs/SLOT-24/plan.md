# Plano · SLOT-24

## Base e escopo

R1 e R8: trabalhar no incremento integrado, preservando políticas, queries e regras dos cards de origem. Sem novas tabelas ou rotas. SLOT-26 fica para depois do sistema concluído e validado, conforme Marcos.

## Backend

R5 e R6: traduções locais de validação, autenticação, recuperação de senha e paginação. Usar PT-BR como padrão da aplicação e do exemplo de ambiente; garantir mensagens portuguesas mesmo em instalações com locale en explícito, sem serviços externos. Preservar chaves de erro e mensagens específicas dos FormRequests.

## Frontend

- R2 e R4: diálogos compartilhados com altura máxima, rolagem, texto quebrável, botão Fechar de 44 px. Preservar as especializações existentes.
- R3: retorno do foco nos diálogos controlados sem Trigger e fechamento do menu móvel após navegação. Manter foco visível e sem índices positivos artificiais no login.
- R5: InputError anuncia erro; cada campo referencia sua própria mensagem estável e indica invalidez. Preservar dicas e as associações já corretas no SlotForm. Revisar formulários integrados, incluindo login, chat, administração, conta e convites.
- R6: traduzir autenticação, configurações, navegação e rótulos acessíveis dos primitivos. Sem modificar URLs Fortify, permissões ou comportamento de envio do chat.

## Testes

| Cenário                       | Verificação                                                                                                                                      |
| ----------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Validação compreensível       | Feature Accessibility/PortugueseValidationTest: credenciais inválidas e regras de data/campos em português; inspeção do campo/erro no navegador. |
| Fluxo por teclado             | Reproduções de agendamento e disciplina já falham no retorno de foco; repetir abertura, Escape e foco após correção; busca e chat por teclado.   |
| Tela pequena e conteúdo longo | Navegador 375 × 812 nos quatro papéis, assunto de 500 caracteres e diálogos.                                                                     |
| Evidência de dispositivo real | Roteiro físico com registro separado por aparelho; nenhum aceite físico sem execução.                                                            |

O projeto não possui runner de testes de componentes. As provas de foco, tamanho e leitura são executadas no navegador; testes PHP cobrem respostas do servidor, sem afirmar que PHPUnit valida DOM React. Não criar testes que apenas procurem strings no código-fonte.

## Riscos

- Dialog sem Trigger precisa preservar o elemento ativo ao abrir, sem interferir no perfil que já retorna foco corretamente.
- Tradução não altera chaves de validação nem mensagens de negócio.
- R7: iPhone e Android reais continuam necessários; Herd bloqueado e QA em Docker não equivalem a validação física.

## Integração em 06/12

A develop avançou para 2be4cec com salas (SLOT-21), reservas (SLOT-22) e dashboard (SLOT-27). Integrar primeiro nesta branch base e depois na SLOT-28. Conferir os formulários recém-integrados em 375 px antes de corrigir erros sem associação ou alvos menores que 44 px, preservando regras de reserva, notificações e permissões. Reexecutar build e CI antes de salvar a integração. Validação física permanece pendente.
