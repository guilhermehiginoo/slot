# SLOT-33 · Aluno avalia o monitor depois de um atendimento

Card: https://slotgestao.atlassian.net/browse/SLOT-33
Tipo: História · Branch: `feature/SLOT-33-avaliar-monitor` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Permitir que um aluno envie uma avaliação anônima da monitoria após concluir um atendimento, limitando a uma avaliação por aluno, vínculo entre monitor e turma e mês.

## Regras de negócio

- Um aluno só pode avaliar a partir de um agendamento próprio que não foi cancelado nem marcado como falta, em um horário que o monitor não cancelou, com término no mês corrente de `America/Fortaleza` e `ends_at` menor ou igual ao momento atual. Sem essa elegibilidade, a tentativa retorna HTTP 403.
- Cada aluno pode enviar no máximo uma avaliação por `class_monitor_id` no mês corrente, usando `YYYY-MM` de `America/Fortaleza`. Uma duplicata retorna erro de validação com a mensagem `Você já avaliou esta monitoria este mês`.
- No mês seguinte, um novo atendimento concluído naquele mês permite nova avaliação.
- A tabela `monitor_review_receipts` guarda somente `user_id`, `class_monitor_id` e `month`, com chave primária nessa combinação. A tabela não guarda a ordem de inserção (no SQLite é `without rowid`), para que a ordem dos recibos não revele quem escreveu cada avaliação. A avaliação é gravada em `monitor_reviews`, que permanece sem referência ao aluno, agendamento ou recibo.
- O recibo e a avaliação são gravados na mesma transação. Nota é obrigatória, inteira, de 1 a 5; comentário é opcional e tem no máximo 500 caracteres.
- Após envio bem-sucedido, a interface exibe `Avaliação enviada`.

## Cenários

```gherkin
Cenário: Avaliar o monitor depois de um atendimento
  Dado que tenho um agendamento não cancelado concluído neste mês com o monitor
  Quando envio a nota 5 e o comentário "Explicou muito bem"
  Então recebo a confirmação "Avaliação enviada"
  E a avaliação não contém dados que identifiquem o aluno

Cenário: Avaliar duas vezes no mesmo mês
  Dado que já avaliei a monitoria neste mês
  Quando tento enviar outra avaliação para o mesmo monitor e turma
  Então vejo "Você já avaliou esta monitoria este mês"

Cenário: Avaliar de novo no mês seguinte
  Dado que avaliei a monitoria no mês anterior
  E tenho um novo atendimento concluído neste mês com o mesmo monitor e turma
  Quando envio uma avaliação
  Então a avaliação do mês corrente é aceita

Cenário: Sem atendimento no mês
  Dado que não tenho atendimento concluído neste mês com o monitor e turma
  Quando tento enviar uma avaliação
  Então recebo HTTP 403
```

## Critérios de aceite

- [x] Criar recibos com chave estrangeira para usuário e vínculo monitor/turma, mês `YYYY-MM` e índice único composto.
- [x] Preservar a estrutura anônima de `monitor_reviews`; gravar recibo e avaliação na mesma transação.
- [x] Autorizar somente alunos elegíveis e impedir duplicidade por aluno, monitoria e mês, considerando `America/Fortaleza`.
- [x] Disponibilizar avaliação nos agendamentos elegíveis, com nota, comentário e confirmação explícita de anonimato e irreversibilidade.
- [x] Exibir `Avaliação enviada` após sucesso e manter a interface utilizável em 375 px.
- [x] Cobrir os quatro cenários com testes de feature.

## Fora do escopo

- Associar avaliações existentes ou novas a usuários, agendamentos ou recibos.
- Permitir edição ou exclusão de avaliações.
