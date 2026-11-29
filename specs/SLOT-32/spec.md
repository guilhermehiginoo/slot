# SLOT-32 · Monitor e professor veem as avaliações

Card: https://slotgestao.atlassian.net/browse/SLOT-32
Tipo: História · Branch: `feature/SLOT-32-avaliacoes-monitoria` · Base: `develop`
Aprovado por: Adrian Felipe Bandeira da Silva

## Objetivo

Permitir que o monitor acompanhe o retorno dos alunos por turma e que o professor acompanhe as médias dos monitores das suas turmas, preservando o anonimato de quem avaliou.

## Regras de negócio

- Cada avaliação tem UUID, referência ao vínculo entre monitor e turma, mês no formato `AAAA-MM`, nota inteira de 1 a 5 e comentário opcional. A tabela `monitor_reviews` não guarda identidade do aluno, ID de agendamento, timestamps ou qualquer data mais precisa que o mês.
- A janela de avaliação contempla o mês atual e os dois meses anteriores no fuso de Natal. A contagem inclui avaliações com e sem comentário.
- Com pelo menos três avaliações, o monitor recebe a média arredondada a uma casa decimal e os comentários de cada turma em ordem aleatória, sem datas ou identificadores.
- Com pelo menos três avaliações, o professor recebe a média e a quantidade por monitor na página da própria turma. Comentários e avaliações individuais não são enviados ao professor.
- Abaixo do mínimo, mostrar “Ainda não há avaliações suficientes para exibir” e omitir a média, a quantidade e os comentários.
- Só o monitor pode consultar as avaliações dos seus vínculos ativos. Só professores da turma podem consultar as médias na página dela. A tentativa de consultar outra turma pela rota do professor retorna 403.

## Cenários

```gherkin
Cenário: Monitor vê suas avaliações
  Dado que sou monitor de IMD0030 T01
  E recebi 3 avaliações nos últimos 3 meses, com notas 4, 5 e 5
  Quando abro "Minhas avaliações"
  Então vejo a média 4,7 e os comentários, sem data e sem quem avaliou

Cenário: Poucas avaliações
  Dado que recebi só 2 avaliações nos últimos 3 meses
  Quando abro "Minhas avaliações"
  Então vejo "Ainda não há avaliações suficientes para exibir"

Cenário: Professor vê a média dos monitores
  Dado que sou professor de IMD0030 T01
  E a monitora Ana recebeu 3 avaliações nos últimos 3 meses
  Quando abro a página da turma
  Então vejo a média e a quantidade de avaliações da Ana

Cenário: Professor de outra turma
  Dado que não sou professor de IMD0040 T01
  Quando tento ver as avaliações dos monitores de IMD0040 T01
  Então recebo um erro 403
```

## Critérios de aceite

- [x] Criar `monitor_reviews`, model e factory. Testar a ausência de `user_id`, `booking_id`, `created_at` e `updated_at`.
- [x] Exibir avaliações por turma ao monitor, considerando somente o mês atual e os dois anteriores. Omitir datas e identificadores dos comentários.
- [x] Aplicar o mínimo de três em ambas as telas. Enviar ao professor somente média e quantidade.
- [x] Manter as telas utilizáveis a 375 px.

## Fora do escopo

- Envio de avaliações pelos alunos e recibo para controle de duplicidade, que pertencem à SLOT-33.

## Suposições para aprovação

- Adicionar um identificador estável a `class_monitor`, preencher os vínculos existentes e manter a unicidade do par turma e usuário.
- Ao remover um monitor, desativar o vínculo e conservar as avaliações. O vínculo deixa de autorizar acesso e some das listas de monitores ativos. Se o mesmo aluno voltar a monitorar a mesma turma, reativar o vínculo anterior. Avaliações ainda dentro da janela de três meses podem voltar a aparecer.
- Usar o calendário de Natal para decidir a virada do mês e esconder também a quantidade quando houver menos de três avaliações.
