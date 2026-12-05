# SLOT-18 · Notificações por e-mail de agendamentos

Card: https://slotgestao.atlassian.net/browse/SLOT-18

Tipo: História · Branch: `feature/SLOT-18-notificacoes-agendamentos` · Base: `develop`

Aprovado por: Adrian Felipe Bandeira da Silva (aprovação na conversa)

## Objetivo

Avisar alunos e monitores por e-mail sobre mudanças nos agendamentos de monitoria.

## Regras de negócio

- Quando um aluno reserva uma vaga, o monitor responsável recebe um e-mail.
- Quando o aluno cancela sua reserva, o monitor responsável recebe um e-mail.
- Quando o monitor cancela um horário, cada aluno com reserva confirmada recebe um e-mail. As reservas afetadas passam a constar como canceladas no histórico, conforme previsto na SLOT-11.
- Os e-mails entram na fila após a confirmação da alteração no banco. Tentativas rejeitadas e cancelamentos repetidos não geram novos avisos.

## Cenários

```gherkin
Cenário: Aluno reserva uma vaga
  Quando o aluno confirma o agendamento
  Então o monitor responsável recebe um e-mail pela fila

Cenário: Aluno cancela o agendamento
  Quando o aluno cancela a reserva dentro do prazo
  Então o monitor responsável recebe um e-mail pela fila

Cenário: Monitor cancela um horário com reservas
  Quando o monitor cancela o horário
  Então cada aluno com reserva confirmada recebe um e-mail pela fila
  E as reservas afetadas aparecem como "Cancelado" no histórico
```

## Critérios de aceite

- [ ] O monitor recebe um e-mail quando o aluno agenda ou cancela.
- [ ] Cada aluno afetado recebe um e-mail quando o monitor cancela o horário.
- [ ] Os e-mails são processados em fila, fora da requisição.
- [ ] Os testes usam `Notification::fake()` para verificar os destinatários.
- [ ] Testes verificam que alterações rejeitadas e cancelamentos repetidos não geram avisos.

## Suposições para aprovação

- O e-mail identifica a disciplina, a data e a hora da monitoria e o que mudou.
- Esta entrega cobre o cancelamento feito pelo monitor. O envio por remoção do monitor da turma fica fora do escopo, conforme os eventos listados nos critérios do backlog.
- A referência para os critérios foi o backlog versionado, porque o Jira exigiu autenticação.
