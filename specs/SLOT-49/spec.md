# SLOT-49 · Melhorar a tela de conversa e polir o frontend

Card: https://slotgestao.atlassian.net/browse/SLOT-49
Tipo: Enhancement · Branch: `enhancement/SLOT-49-tela-conversa` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Deixar a conversa com cara de app de chat e, a pedido do time, dar uma polida no resto do frontend antes da apresentação, sem mudar regra de negócio.

## O QA

Feito em 07/12/2026 com os dados de demonstração, como visitante, aluno, monitor, professor e admin: 28 páginas em 1440px e em 375px. Nenhuma página estoura a largura nem tem erro de JavaScript. O que incomodava:

- Conversa: cabeçalho na largura toda e mensagens presas à esquerda; data e hora repetidas em cada mensagem; balão recebido sumindo no fundo branco.
- Lista de conversas: sem hora da última mensagem e sem saber se fui eu quem mandou.
- Paginação com "Anterior" e "Próximo" desabilitados em listas de uma página só.
- Página inicial só com título e dois botões.
- Agenda da sala: breadcrumb vazio e navegação de semanas com três botões largos empilhados.
- Visão geral: link da seção quebrando torto no celular; "Próximos atendimentos" do monitor repetindo a mesma linha por aluno.
- Admin › Salas: "Desativar" em vermelho sólido em toda linha.
- Buscar pessoas: cartão grande de dica em cima da lista já preenchida.
- Meus agendamentos: botão de cancelar dentro da coluna de status.

## Regras

- R1: cabeçalho, mensagens e campo de texto da conversa ficam na mesma coluna, centralizada.
- R2: mensagens seguidas da mesma pessoa, no mesmo dia e com até 5 minutos entre elas, ficam agrupadas; só a última mostra a hora.
- R3: um separador mostra o dia ("Hoje", "Ontem" ou a data) quando o dia muda.
- R4: a lista de conversas mostra a hora (ou o dia) da última mensagem e "Você:" quando foi o usuário quem mandou.
- R5: a paginação só mostra "Anterior" e "Próximo" quando há mais de uma página.
- R6: "Próximos atendimentos" mostra cada horário uma vez, com a quantidade de alunos.

## Fora do escopo

- Mudanças de regra de negócio e de permissões.
