# SLOT-34 · Aluno avalia o monitor pelo chat

Card: https://slotgestao.atlassian.net/browse/SLOT-34
Tipo: História · Branch: `feature/SLOT-34-avaliar-monitor-pelo-chat` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Quem tira dúvida pelo chat (SLOT-20) também recebe ajuda do monitor, mas hoje só consegue avaliá-lo depois de um atendimento presencial (SLOT-33). Este card deixa o aluno avaliar o monitor pela conversa, com a mesma avaliação anônima e o mesmo limite de uma por monitoria e mês.

## Regras de negócio

- R1: o aluno (papel aluno) avalia pela conversa quando a outra pessoa da conversa é monitora de alguma turma do semestre atual e mandou pelo menos uma mensagem nessa conversa no mês corrente (fuso `America/Fortaleza`). Fora disso, recebe 403, inclusive quem não participa da conversa.
- R2: o formulário pergunta sobre qual turma foi a ajuda e oferece só as turmas do semestre atual em que a pessoa é monitora (monitoria ativa). Outra turma: "Selecione uma turma em que a pessoa é monitora.".
- R3: nota, comentário e confirmação de anonimato são os mesmos da SLOT-33 (nota de 1 a 5 obrigatória, comentário opcional de até 500 caracteres).
- R4: usa o mesmo recibo mensal da SLOT-33 (aluno, monitoria e mês): avaliar pelo chat ou pelo atendimento conta como a mesma avaliação do mês. A segunda tentativa mostra "Você já avaliou esta monitoria este mês".
- R5: a avaliação continua anônima: nada nela aponta para o aluno nem para a conversa.
- R6: a conversa mostra o botão "Avaliar monitor" quando R1 vale para quem está vendo. O botão aparece sem recarregar a página quando o monitor responde com a conversa aberta.
- R7: depois do envio, aparece "Avaliação enviada".

## Cenários

```gherkin
Cenário: Avaliar depois de uma conversa
  Dado que a monitora Ana me respondeu no chat este mês
  Quando avalio a Ana pela conversa, escolhendo a turma IMD0030 T01
  Então a avaliação é enviada

Cenário: O monitor não respondeu
  Dado que mandei mensagem para a Ana este mês e ela não respondeu
  Quando tento avaliar a Ana pela conversa
  Então recebo um erro 403

Cenário: Já avaliei pelo atendimento
  Dado que já avaliei a Ana em IMD0030 T01 este mês depois de um atendimento
  Quando tento avaliar a Ana pela conversa nessa turma
  Então vejo "Você já avaliou esta monitoria este mês"

Cenário: Só as turmas da monitora
  Quando avalio a Ana pela conversa escolhendo uma turma em que ela não é monitora
  Então vejo "Selecione uma turma em que a pessoa é monitora."
```

## Critérios de aceite

- [ ] Também pode avaliar quem recebeu, no mês corrente, pelo menos uma mensagem do monitor em uma conversa com ele.
- [ ] O formulário pergunta sobre qual turma foi a ajuda e mostra só as turmas em que a pessoa é monitora.
- [ ] Usa o mesmo recibo mensal da SLOT-33: avaliar pelo chat ou pelo atendimento conta como a mesma avaliação do mês.
- [ ] A conversa mostra o botão "Avaliar monitor" quando a outra pessoa é monitora e já respondeu no mês.
- [ ] A tela funciona com 375px de largura.

## Fora do escopo

- Editar ou apagar avaliações (como na SLOT-33).
- Avaliar professores pelo chat.

## Decisões

- Só turmas do semestre atual entram nas opções: a ajuda pelo chat é sobre a monitoria em andamento. (Claude)
- As turmas já avaliadas no mês continuam nas opções, e a tentativa repetida mostra a mensagem da R4, como pede o cenário. (Claude)

## Suposições

- Só quem tem papel aluno avalia, como na SLOT-33. Um monitor também é aluno e pode avaliar outro monitor que o ajudou.
- A parte que grava o recibo e a avaliação sai da Action da SLOT-33 para uma Action própria, usada pelos dois caminhos, sem mudar o comportamento do atendimento.
