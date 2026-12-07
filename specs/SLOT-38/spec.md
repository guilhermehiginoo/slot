# SLOT-38 · Impedir edição de horário com agendamentos confirmados

Card: https://slotgestao.atlassian.net/browse/SLOT-38
Tipo: Bugfix · Branch: `bugfix/SLOT-38-bloquear-edicao-horario-agendado` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

A SLOT-11 só deixa o monitor editar um horário sem agendamentos, mas o sistema aceita a edição de um horário já agendado: o monitor muda capacidade, data e local por cima do combinado com os alunos. Este card bloqueia essa edição no servidor e na tela.

## O bug

Encontrado no QA da SLOT-37, em 01/12/2026 (develop `9ccc068`, SQLite com seed).

1. Entrar como `monitor@slot.test` e abrir "Meus horários".
2. Editar IMD0030 T02 em 07/12/2026, das 14h às 16h, Sala A204, que tem quatro agendamentos confirmados.
3. Reduzir a capacidade de 4 para 1 e salvar.

- **Acontece:** a alteração é aceita e o horário passa a mostrar uma vaga com quatro agendamentos. Data e local também mudam sem conferir os agendamentos.
- **Deveria:** a edição de um horário com agendamentos é recusada com uma mensagem clara, e a tela nem oferece "Editar" para ele.

## Regras de negócio

- R1: um horário com pelo menos um agendamento ativo (qualquer status menos cancelado) não pode ser editado: nem capacidade, nem data, nem local. A tentativa mostra "Este horário já tem agendamentos e não pode ser editado. Para mudar, cancele o horário." e nada muda.
- R2: a conferência acontece no servidor, na mesma transação que salva, com o horário travado, para um agendamento que chega no mesmo instante não escapar.
- R3: horário sem agendamentos, ou só com agendamentos cancelados, continua editável como hoje.
- R4: em "Meus horários", o horário com agendamentos não mostra "Editar" e mostra "Com agendamentos". Cancelar continua disponível.

## Cenários

```gherkin
Cenário: Horário com agendamentos não pode ser editado
  Dado um horário meu com quatro agendamentos confirmados e capacidade 4
  Quando mudo a capacidade para 1
  Então vejo "Este horário já tem agendamentos e não pode ser editado. Para mudar, cancele o horário."
  E o horário continua com capacidade 4

Cenário: Data e local também ficam bloqueados
  Dado um horário meu com um agendamento confirmado
  Quando mudo a data e o local
  Então vejo a mesma mensagem
  E a data e o local não mudam

Cenário: Horário só com agendamentos cancelados continua editável
  Dado um horário meu cujos agendamentos foram todos cancelados
  Quando mudo a capacidade
  Então a alteração é salva

Cenário: A tela não oferece editar horário agendado
  Dado um horário meu com agendamento e outro sem
  Quando abro "Meus horários"
  Então só o horário sem agendamento mostra "Editar"
  E o horário com agendamento mostra "Com agendamentos"
```

## Critérios de aceite

- [ ] Edição de horário com agendamento ativo é recusada no servidor, com mensagem clara e teste de regressão para a atualização direta.
- [ ] Horário sem agendamentos ativos continua editável.
- [ ] "Meus horários" esconde "Editar" e mostra "Com agendamentos" no horário agendado, em 375px também.

## Fora do escopo

- Avisar os alunos de mudanças no horário (a edição agendada deixa de existir).
- Cancelar horário com agendamentos: já funciona e continua igual (SLOT-11 e SLOT-18).

## Suposições

- Agendamentos `attended` e `no_show` também bloqueiam: são combinados que já aconteceram.
- A mensagem fica no campo "Início" do formulário, como as outras mensagens gerais do horário.
