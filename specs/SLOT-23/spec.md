# SLOT-23 · Buscar professores e monitores

Card: https://slotgestao.atlassian.net/browse/SLOT-23
Tipo: História · Branch: `feature/SLOT-23-buscar-professores-e-monitores` · Base: `develop`
Aprovado por: Guilherme Higino (aprovação explícita no chat em 02/12/2026)

## Objetivo

Quem usa o Slot quer descobrir quem dá aula ou monitoria de quê e chegar até a pessoa. A busca de pessoas e o perfil público mostram professores e monitores do semestre atual, com as turmas e, para monitores, os horários que dá para agendar. A SLOT-20 (mensagens diretas) depende deste perfil.

## Regras de negócio

- R1: Qualquer usuário autenticado e com e-mail verificado (aluno, professor ou admin) acessa a busca e os perfis. Visitante vai para o login.
- R2: Aparecem na busca só as pessoas públicas: professores de pelo menos uma turma do semestre atual (`config('slot.current_semester')`) e alunos que são monitores de pelo menos uma turma do semestre atual. Alunos comuns, admins sem turma e professores sem turma no semestre não aparecem.
- R3: A busca é pelo nome e não diferencia maiúsculas nem acentos ("joao" encontra "João"). O filtro de papel tem as opções `Todos`, `Professores` e `Monitores`.
- R4: Cada resultado mostra o nome, o papel ("Professor" ou "Monitor") e os códigos das disciplinas do semestre atual sem repetição (por exemplo, "Monitor · IMD0030, IMD0040"). A lista vem em ordem alfabética, paginada de 15 em 15.
- R5: Sem termo de busca, a página mostra uma orientação (empty state) explicando que dá para buscar professores e monitores do semestre pelo nome, com a lista de todas as pessoas públicas logo abaixo. Uma busca sem resultado mostra um empty state com "Nenhum professor ou monitor encontrado".
- R6: O perfil de quem não é público (R2) responde 404. Isso vale também para o próprio usuário.
- R7: O perfil mostra nome, papel e as turmas do semestre atual ("IMD0030 · Nome da disciplina · T01", com link para a página da disciplina). Para o professor, são as turmas em que dá aula; para o monitor, as turmas em que é monitor. O e-mail e outros dados privados nunca chegam às props.
- R8: O perfil do monitor lista os próximos horários dele: futuros, não cancelados, de turmas do semestre atual, em ordem de início e paginados de 15 em 15. Cada horário pode ser agendado ali com o mesmo diálogo e as mesmas regras da página da disciplina. O próprio monitor vê os seus horários sem o botão de agendar.
- R9: O cabeçalho do perfil reserva o lugar do botão "Enviar mensagem", mas nenhum botão aparece até a SLOT-20 existir.
- R10: O item "Buscar pessoas" aparece no menu dos espaços do aluno, do professor e do admin. As telas funcionam com 375px.

## Cenários

```gherkin
Cenário: Buscar um monitor
  Dado que o João é monitor de IMD0030 T01
  Quando busco "joao" em Pessoas
  Então vejo o João marcado como "Monitor" de "IMD0030"

Cenário: Filtrar por papel
  Dado que a professora Ana dá aula em IMD0030 T01 e o João é monitor dela
  Quando filtro por "Professores"
  Então vejo a Ana e não vejo o João

Cenário: Busca sem termo
  Quando abro Pessoas sem buscar nada
  Então vejo a orientação de que dá para buscar professores e monitores pelo nome
  E vejo a lista de professores e monitores do semestre em ordem alfabética

Cenário: Perfil do monitor
  Quando abro o perfil do João
  Então vejo as turmas em que ele é monitor e os próximos horários disponíveis dele
  E consigo agendar um horário por ali

Cenário: Perfil do professor
  Quando abro o perfil da professora Ana
  Então vejo as turmas em que ela dá aula neste semestre

Cenário: Alunos que não são monitores
  Quando busco um aluno que não é monitor
  Então ele não aparece nos resultados

Cenário: Perfil de quem não é público
  Dado que o Pedro é um aluno que não é monitor
  Quando abro a URL do perfil do Pedro
  Então recebo um erro 404
```

## Critérios de aceite

- [ ] A busca de pessoas encontra pelo nome, sem diferenciar maiúsculas nem acentos, e filtra por `professor | monitor`.
- [ ] Só professores e monitores do semestre atual aparecem na busca. Alunos comuns não aparecem (privacidade).
- [ ] O perfil mostra nome, papel, turmas e, para monitores, os próximos horários disponíveis. O e-mail não aparece.
- [ ] O perfil já tem o lugar do botão "Enviar mensagem", que a SLOT-20 ativa.

## Fora do escopo

- O botão e a conversa de "Enviar mensagem": SLOT-20.
- Foto, bio ou qualquer outro campo de perfil além de nome e papel.
- Pessoas de semestres anteriores.

## Decisões

- Quem pode buscar → qualquer usuário logado e verificado (Guilherme)
- Busca sem termo → empty state com orientação, mostrando quem pode aparecer (Guilherme)
- Monitor de várias turmas → todas as disciplinas no resultado, sem repetir (Guilherme)
- Perfil de quem não é público → 404, inclusive para o próprio usuário (Guilherme)
- Botão "Enviar mensagem" → nada visível agora, só o lugar no cabeçalho (Guilherme)
- Agendar pelo perfil → mesmo diálogo e regras da página da disciplina; o monitor não agenda consigo mesmo (Guilherme)
- Turmas no perfil → código, nome da disciplina e número da turma, com link para a disciplina (Guilherme)
- Filtro → `Todos / Professores / Monitores` junto da busca (Guilherme)

## Suposições

- A orientação da busca vazia aparece acima da lista completa, e não no lugar dela.
- O caminho é `/pessoas` e o perfil é `/pessoas/{user}`, com o id numérico. Os nomes de rota são `people.index` e `people.show`, seguindo o AGENTS.md.
- A normalização de nome reaproveita a ideia do `search_name` da `Course` (minúsculas e sem acento).
- Um aluno que é monitor aparece como "Monitor". Professor não pode ser monitor, porque só alunos são monitores (SLOT-10), então ninguém tem os dois papéis.
- Admin aparece na busca só se também for professor de alguma turma do semestre atual (R2).
