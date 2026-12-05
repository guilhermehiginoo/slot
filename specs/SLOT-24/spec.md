# SLOT-24 · Revisão de mobile e acessibilidade

Card: https://slotgestao.atlassian.net/browse/SLOT-24
Tipo: Enhancement · Branch: `enhancement/SLOT-24-mobile-acessibilidade` · Base: `develop`
Aprovado por: Marcos Souza

## Objetivo

Permitir que aluno, monitor, professor e administrador usem os fluxos já integrados em telas pequenas e por teclado, com erros compreensíveis e textos consistentes em português.

## Regras de negócio

- R1: revisar o incremento integrado à `develop`, incluindo busca de disciplinas/pessoas, agendamento, atendimentos, convites, administração, autenticação/configurações e chat/caixa de entrada. Preservar autorizações e regras dos cards de origem.
- R2: manter as páginas utilizáveis em 375 px, sem rolagem horizontal da página ou conteúdo/ações inacessíveis. Diálogos devem permitir rolagem interna quando excederem a altura disponível. Nomes, assuntos e mensagens longas devem quebrar sem esconder controles.
- R3: busca, agendamento e chat devem permitir navegação por Tab/Shift+Tab, ativação por teclado e foco visível. Diálogos devem conter o foco, fechar por Escape e devolvê-lo ao controle de origem. Ao selecionar um destino no menu móvel, fechar o menu e permitir interação com a página de destino.
- R4: controles essenciais apenas com ícone devem ter nome acessível em português e área de toque de pelo menos 44 × 44 px. No chat, preservar Enter/Shift+Enter e a composição de texto existentes, sem envio duplicado.
- R5: todo erro de validação do servidor deve aparecer próximo ao campo correspondente, associado ao campo para tecnologia assistiva e anunciado quando surgir. Erros gerais de negócio devem ter localização identificável no formulário.
- R6: revisar textos visíveis e nomes acessíveis de autenticação, conta, navegação e componentes compartilhados para PT-BR, inclusive validações de servidor. Caminhos do Fortify e identificadores de código permanecem conforme o projeto. Não instalar tradutor nem enviar texto a serviço externo.
- R7: executar e registrar testes em desktop e 375 px; fornecer roteiro para Safari no iPhone real disponível com Marcos. O aceite que exige Android e iOS reais só será marcado depois de evidência dos dois. Emulação não equivale a celular físico.
- R8: coordenar o idioma com a SLOT-42, que documenta os exemplos encontrados no QA; não encerrar esse card separado automaticamente. Bugs funcionais SLOT-38, 39 e 41 e funcionalidades de PRs ainda não integrados ficam fora desta mudança.

## Cenários

```gherkin
Cenário: Fluxo por teclado
  Dado um usuário autenticado com acesso ao fluxo
  Quando busca uma disciplina, agenda e abre uma conversa usando teclado
  Então encontra e aciona os controles com foco visível
  E ao fechar um diálogo por Escape o foco volta ao controle de origem

Cenário: Validação compreensível
  Dado um formulário com valores inválidos enviados ao servidor
  Quando o servidor rejeita o envio
  Então o erro aparece em português próximo ao campo
  E o campo identifica e referencia sua mensagem de erro

Cenário: Tela pequena e conteúdo longo
  Dado o incremento integrado com textos longos
  Quando uso uma viewport de 375 px e abro os diálogos
  Então consigo ler o conteúdo e alcançar as ações sem transbordamento da página

Cenário: Evidência de dispositivo real
  Dado que os testes de navegador foram executados
  Quando apenas o iPhone real foi verificado
  Então o teste físico de Android permanece pendente
  E a tarefa não é declarada integralmente concluída
```

## Critérios de aceite

- [ ] Fluxos integrados testados em Android e iOS reais, com problemas corrigidos e evidências registradas.
- [ ] Formulários exibem erros de servidor junto aos campos e com associação acessível.
- [ ] Busca, agendamento e chat utilizáveis por teclado.
- [ ] Textos visíveis e acessíveis revisados para consistência em português.
- [ ] CI, build e inspeção manual em desktop/375 px aprovados; limitações de dispositivo documentadas.

## Fora do escopo

- Alterar regras de agendamento, cancelamento, privacidade, notificações ou avaliações.
- Antecipar cadastro/reserva de salas e dashboard de PRs ainda abertos.
- Redesenhar o Figma ou adicionar mídia no chat.

## Decisões e suposições para aprovação

- Marcos informou em 05/12 que, neste momento, tem apenas iPhone disponível.
- Propõe-se PT-BR também para autenticação/configurações e erros genéricos, conforme o critério de consistência e exemplos da SLOT-42.
- Propõe-se 44 px como tamanho mínimo dos controles essenciais com ícone, preservando o padrão já usado no produto.
- A checagem de 05/12 reproduziu perda de foco nos diálogos de agendamento e disciplina, erros sem associação no login/chat/admin e menu móvel que permanece aberto após navegar. O perfil do aluno e a associação dos erros do formulário de horários já funcionam; devem ser preservados.
