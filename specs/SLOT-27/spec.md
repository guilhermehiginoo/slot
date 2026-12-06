# SLOT-27 · Dashboard por papel

Card: https://slotgestao.atlassian.net/browse/SLOT-27

Tipo: Melhoria · Branch: `enhancement/SLOT-27-dashboard-por-papel` · Base: `develop`

Aprovado por: Adrian Felipe Bandeira da Silva (aprovação na conversa)

## Objetivo

Mostrar na Visão geral as informações e os atalhos que cada pessoa precisa para a próxima ação.

## Critérios de aceite

- [ ] O aluno vê seus próximos agendamentos, o total de mensagens não lidas e um campo que leva à busca de disciplinas com o termo preenchido.
- [ ] Quem atua como monitor vê os próximos atendimentos próprios agrupados por turma.
- [ ] O professor vê apenas suas turmas, com a quantidade de solicitações de monitoria pendentes em cada uma.
- [ ] O administrador vê os totais de usuários, disciplinas, turmas e salas.
- [ ] Cada seção vazia orienta a próxima ação e oferece um link correspondente.
- [ ] Os cartões e os atalhos funcionam em 375 px.

## Dependências

- SLOT-13 para busca de disciplinas e SLOT-15 para os agendamentos do aluno.
- SLOT-17 para os próximos atendimentos do monitor e SLOT-19 para as solicitações pendentes do professor.
- SLOT-21 para o total de salas e SLOT-29 para o total de mensagens não lidas.

## Suposições para aprovação

- O espaço de monitor complementa a Visão geral do papel principal. Um aluno que também monitora continua vendo seus próprios agendamentos e mensagens.
- Os totais administrativos contam os registros cadastrados. As próximas atividades aparecem da mais próxima para a mais distante.
- Os convites de monitoria pendentes que já aparecem na Visão geral continuam disponíveis.
- Os critérios vieram do backlog versionado.
