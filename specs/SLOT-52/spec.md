# SLOT-52 · Filtros de disciplinas e editar ou apagar mensagens

Card: https://slotgestao.atlassian.net/browse/SLOT-52
Tipo: Enhancement · Branch: `enhancement/SLOT-52-filtros-e-mensagens` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Com muitas disciplinas em produção, o aluno não acha quem atende: a lista mistura disciplinas com monitor e vazias. E no chat uma mensagem enviada não pode ser corrigida nem apagada.

## Regras de negócio

### Filtros de disciplinas

- R1: a lista de disciplinas tem os filtros Todas, Com monitor e Com horário aberto, combináveis com a busca.
- R2: Com monitor é a disciplina com ao menos um monitor ativo numa turma do semestre atual.
- R3: Com horário aberto é a disciplina com ao menos um horário não cancelado e futuro numa turma do semestre atual.
- R4: o aluno abre a lista em Com monitor; professor e admin em Todas.
- R5: cada disciplina mostra quantos monitores (distintos) e quantos horários abertos tem no semestre atual.
- R6: filtro sem resultado mostra um aviso com o atalho para ver todas.

### Editar e apagar mensagens

- R7: só o autor edita ou apaga a própria mensagem, sem limite de tempo, e só enquanto participa da conversa.
- R8: a mensagem apagada perde o texto e aparece como "Mensagem apagada" para os dois lados, também na prévia da lista de conversas. Ela não pode mais ser editada.
- R9: a mensagem editada mostra "(editada)"; ao passar o mouse ou tocar, aparece a data e a hora da edição.
- R10: editar e apagar avisam o outro lado em tempo real, pelo mesmo canal privado da conversa.
- R11: o texto editado segue a validação do envio: obrigatório e até 2000 caracteres.

## Cenários

```gherkin
Cenário: Filtrar disciplinas com monitor
  Dado as disciplinas IMD0030, com monitor, e IMD0029, sem monitor
  Quando o aluno abre a lista de disciplinas
  Então vê só a IMD0030, com a contagem de monitores e de horários

Cenário: Filtrar disciplinas com horário aberto
  Dado a IMD0030 com um horário futuro e a IMD0041 só com horário cancelado
  Quando escolho Com horário aberto
  Então vejo só a IMD0030

Cenário: Editar a própria mensagem
  Quando edito a minha mensagem
  Então ela mostra o novo texto e "(editada)" com a data da edição

Cenário: Apagar a própria mensagem
  Quando apago a minha mensagem
  Então os dois lados veem "Mensagem apagada"

Cenário: Não mexer na mensagem de outra pessoa
  Quando tento editar ou apagar a mensagem do outro participante
  Então recebo acesso negado
```

## Fora do escopo

- Limite de tempo para editar ou apagar.
- Histórico das versões de uma mensagem editada.

## Decisões

- Um card para os dois assuntos → sim (Guilherme Higino).
- Limite de tempo para editar → nenhum (Guilherme Higino).
- Data da edição → aparece ao passar o mouse ou tocar em "(editada)" (Guilherme Higino).

## Suposições

- Disciplina arquivada continua fora da lista em qualquer filtro.
- O filtro "com turma" ficou de fora: Com monitor já cobre o caso.
