# SLOT-19 · Aluno solicita ser monitor

Card: https://slotgestao.atlassian.net/browse/SLOT-19
Tipo: História · Branch: `feature/SLOT-19-solicitar-monitoria` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Hoje só o professor inicia a monitoria, por convite (SLOT-10). Com este card, o aluno também pode pedir para ser monitor de uma turma, e os professores dela aprovam ou recusam. A solicitação já é o consentimento do aluno, então a aprovação o torna monitor sem convite.

## Regras de negócio

- R1: só usuários com papel aluno solicitam, e só para turmas do semestre atual de disciplinas ativas. Professor e admin não veem o botão e recebem 403.
- R2: o card da turma na página da disciplina (SLOT-13) tem o botão "Quero ser monitor", que abre um modal com a mensagem opcional (até 500 caracteres) e o botão "Enviar solicitação". Depois de enviar, aparece "Solicitação enviada.".
- R3: só uma solicitação pendente por aluno e turma: "Você já tem uma solicitação pendente para esta turma". Quem já é monitor da turma recebe "Você já é monitor desta turma.". Mensagem longa: "A mensagem deve ter no máximo 500 caracteres.".
- R4: no card da turma, o aluno vê a situação da sua última solicitação: "Pendente"; "Recusada" com o motivo; ou, sendo monitor, "Você é monitor desta turma." (com "Aprovada" quando veio de uma solicitação). Sem solicitação pendente e sem ser monitor, o botão aparece, inclusive depois de uma recusa.
- R5: os professores da turma veem as solicitações pendentes na página da turma (SLOT-9), com "Aprovar" e "Recusar".
- R6: aprovar muda a solicitação para "Aprovada" e cria a linha em `class_monitor` (aprovado por quem aprovou, agora) na mesma transação. Um monitor removido antes volta a ser monitor. Aparece "Solicitação aprovada.".
- R7: recusar exige o motivo, de até 500 caracteres ("Informe o motivo da recusa."). Aparece "Solicitação recusada.".
- R8: só uma solicitação pendente pode ser aprovada ou recusada: "Esta solicitação não está mais pendente.".
- R9: só os professores da turma aprovam ou recusam; os demais recebem 403.
- R10: o seeder dá ao `student@slot.test` uma solicitação pendente em IMD0030 T01 e uma recusada, com motivo, em IMD0030 T02.

## Cenários

```gherkin
Cenário: Aluno envia uma solicitação
  Dado que sou aluno e não sou monitor de IMD0030 T01
  Quando solicito ser monitor de IMD0030 T01 com uma mensagem curta
  Então a solicitação aparece como "Pendente" para mim
  E os professores de IMD0030 T01 a veem na página da turma

Cenário: O professor aprova
  Dado que existe uma solicitação pendente do João para IMD0030 T01
  Quando o professor aprova
  Então o João vira monitor de IMD0030 T01
  E a solicitação aparece como "Aprovada"

Cenário: O professor recusa
  Quando o professor recusa informando um motivo
  Então o João vê "Recusada" e o motivo

Cenário: Solicitação repetida
  Dado que já tenho uma solicitação pendente para IMD0030 T01
  Quando tento solicitar de novo
  Então vejo "Você já tem uma solicitação pendente para esta turma"

Cenário: Monitor não solicita
  Dado que sou monitor de IMD0030 T01
  Quando tento solicitar ser monitor de IMD0030 T01
  Então vejo "Você já é monitor desta turma."
```

## Critérios de aceite

- [ ] Botão de solicitar no card da turma, na página da disciplina (SLOT-13).
- [ ] A solicitação tem status `pending | approved | rejected`, mensagem opcional e motivo da recusa.
- [ ] Só uma solicitação pendente por aluno por turma. Quem já é monitor da turma não pode solicitar.
- [ ] A aprovação cria a linha em `class_monitor` na mesma transação.
- [ ] As telas funcionam com 375px de largura.

## Fora do escopo

- E-mail ao professor ou ao aluno (não está no card).
- Uma lista de "Minhas solicitações" no painel do aluno (SLOT-27).
- Desistir de uma solicitação pendente.

## Decisões

- A situação da solicitação aparece no card da turma, onde o aluno a enviou, e não numa página nova. (Claude)
- Depois de uma recusa, o aluno pode solicitar de novo: o card limita só a solicitação pendente. (Claude)

## Suposições

- Um convite pendente da mesma turma não impede a solicitação, e a aprovação não mexe no convite.
- A tabela já existe (SLOT-9). Este card só acrescenta a coluna do motivo da recusa.
- A mensagem e o motivo são texto puro, sem formatação.
