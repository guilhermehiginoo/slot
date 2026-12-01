# SLOT-17 · Lista de atendimentos do monitor

Card: https://slotgestao.atlassian.net/browse/SLOT-17
Tipo: História · Base: `develop`
Branch: `feature/SLOT-17-lista-atendimentos`
Aprovado por: Marcos Souza (aprovação explícita no chat em 01/12/2026)

## Objetivo

O monitor consulta seus próximos atendimentos, identifica quem agendou e lê o assunto para se preparar. A SLOT-15, dependência do card, já entrou na develop pelo PR #18.

## Regras de negócio

- R1: Somente alunos autenticados, com e-mail verificado e vínculo ativo de monitoria acessam a lista. O servidor recusa os demais com 403; visitantes vão ao login.
- R2: A lista contém somente agendamentos confirmados em horários futuros, não cancelados, publicados pelo monitor autenticado em turmas nas quais ele ainda é monitor. Não inclui horários sem agendamentos, agendamentos cancelados, horários passados ou dados de outros monitores.
- R3: Ordenar por início do horário e, no mesmo horário, por nome do aluno e identificador do agendamento. Agrupar visualmente pelo dia no fuso America/Fortaleza, usado pelo projeto.
- R4: Mostrar aluno, assunto, início e fim, disciplina, turma e local. Assunto ausente aparece como "Assunto não informado". A lista é paginada, com 15 agendamentos por página; um dia pode continuar na página seguinte.
- R5: "Ver perfil" abre um diálogo acessível com nome e papel do aluno daquele atendimento. O servidor envia somente os campos necessários; não expõe e-mail, credenciais, outros agendamentos ou dados privados. Não é um diretório público de pessoas.
- R6: A SLOT-20 ainda não existe. Não exibir uma ação de conversa sem destino funcional; a integração com mensagens fica para esse card.
- R7: O menu do espaço do monitor contém "Atendimentos". Sem resultados, a página explica que ainda não há próximos atendimentos. Funciona em desktop e com 375px, sem rolagem horizontal; ações têm área de toque de pelo menos 44px.

## Cenários

```gherkin
Cenário: Monitor consulta seus próximos atendimentos
  Dado que sou monitor ativo e tenho agendamentos confirmados futuros
  Quando abro Atendimentos
  Então vejo os alunos e assuntos agrupados por dia, em ordem de horário
  E vejo disciplina, turma, local e início e fim de cada atendimento

Cenário: Dados de outros monitores e atendimentos inválidos ficam ocultos
  Dado que há horários passados, cancelados e de outro monitor
  E há agendamentos cancelados e turmas em que não sou mais monitor
  Quando consulto a lista
  Então nenhum desses agendamentos aparece

Cenário: Perfil do aluno respeita a privacidade
  Dado que um aluno agendou um atendimento comigo
  Quando aciono Ver perfil
  Então vejo seu nome e papel em um diálogo acessível
  E os dados recebidos não contêm e-mail nem credenciais

Cenário: Quem não é monitor não acessa a lista
  Dado que sou aluno sem vínculo de monitoria, professor ou administrador
  Quando tento acessar Atendimentos diretamente
  Então recebo 403
  E um visitante sem login é encaminhado para entrar

Cenário: Lista vazia e assunto ausente
  Dado que não tenho próximos atendimentos
  Quando abro a lista
  Então vejo um estado vazio explicativo
  E quando há atendimento sem assunto vejo Assunto não informado

Cenário: Muitos agendamentos são paginados sem perder a ordenação
  Dado que tenho mais de 15 próximos agendamentos
  Quando avanço para a próxima página
  Então continuo a lista ordenada sem duplicar nem omitir registros
```

## Critérios de aceite

- [ ] Próximos atendimentos agrupados por dia, mostrando cada aluno e assunto.
- [ ] Cada atendimento permite consultar o perfil restrito do aluno; conversa depende da SLOT-20.
- [ ] Autorização no servidor, seleção mínima de campos e ausência de N+1.
- [ ] Cenários cobertos por testes de feature com TestDox.
- [ ] Conferência visual em desktop e 375px e `composer ci:check` aprovado.

## Fora do escopo

- Publicar horários (SLOT-11), agendar (SLOT-15), cancelar (SLOT-16), notificações (SLOT-18), chat (SLOT-20), diretório público (SLOT-23), dashboard (SLOT-27) e presença (SLOT-28).
- Histórico, exportação e filtros adicionais não solicitados no card.

## Suposições para aprovação

- "Próximos" significa início estritamente posterior ao momento da consulta, seguindo o scope já existente em Slot; atendimentos em andamento ficam fora.
- O vínculo ativo é necessário para consultar os alunos de uma turma; um ex-monitor não mantém esse acesso.
- Como ainda não há perfil público, o perfil exigido pelo card é apresentado em diálogo restrito, sem antecipar a SLOT-23. Essa solução precisa ser aprovada pelo responsável.
- O agrupamento é por dia dentro da página; paginação por agendamentos reaproveita o padrão do projeto.
- Marcos autorizou a publicação em `feature/SLOT-17-lista-atendimentos`, nome exigido pelo CI do time, em 01/12/2026.

## Aprovação

Marcos Souza aprovou esta especificação e autorizou registrar seu nome em 01/12/2026. Perfil restrito, paginação e demais suposições acima incluídos na aprovação.
