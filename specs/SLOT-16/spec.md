# SLOT-16 · Cancelar agendamento

Card: https://slotgestao.atlassian.net/browse/SLOT-16
Tipo: História · Branch: `feature/SLOT-16-cancelar-agendamento` · Base: `develop`
Aprovado por: Adrian Felipe Bandeira da Silva (aprovação na conversa)

## Objetivo

Permitir que o aluno cancele seu agendamento pela página **Meus agendamentos** e libere a vaga para outra pessoa.

## Regras de negócio

- O aluno só pode cancelar um agendamento próprio com status confirmado.
- A antecedência mínima é configurável e tem valor padrão de duas horas. O prazo é calculado a partir do início do horário.
- Após o prazo, o sistema exibe “Agendamentos só podem ser cancelados até 2 horas antes” com o prazo configurado na mensagem.
- O cancelamento muda o status para **Cancelado**, libera a vaga e mantém o agendamento no histórico.

## Cenários

```gherkin
Cenário: Cancelar a tempo
  Dado que meu agendamento começa daqui a mais de 2 horas
  Quando cancelo
  Então ele aparece como "Cancelado" e a vaga é liberada

Cenário: Cancelar tarde demais
  Dado que meu agendamento começa daqui a menos de 2 horas
  Quando tento cancelar
  Então vejo "Agendamentos só podem ser cancelados até 2 horas antes"
```

## Critérios de aceite

- [ ] O prazo de cancelamento vem da configuração e o padrão é de duas horas.
- [ ] Agendamentos cancelados continuam no histórico.
- [ ] A vaga liberada pode ser reservada novamente.
- [ ] Apenas o aluno dono de um agendamento confirmado pode cancelá-lo.

## Fora do escopo

- Notificações por e-mail de agendamentos, previstas na SLOT-18.

## Suposições para aprovação

- Com exatamente duas horas de antecedência, o aluno ainda pode cancelar, conforme “até 2 horas antes”.
- A ação fica em **Meus agendamentos**, entregue pela SLOT-15.
- A descrição e os critérios vieram do backlog versionado. A versão atual do card no Jira precisa ser conferida.
