# SLOT-21 · Cadastro de salas

Card: https://slotgestao.atlassian.net/browse/SLOT-21
Tipo: História · Branch: `feature/SLOT-21-cadastro-salas` · Base: `develop`
Aprovado por: Renan Avelino

## Objetivo

Permitir que o administrador cadastre e mantenha o catálogo de salas do IMD, por cadastro manual ou pela importação do levantamento produzido pela SLOT-12, sem perder a referência histórica usada por turmas e horários.

## Contrato do CSV da SLOT-12

- O arquivo é `database/data/rooms.csv`.
- O arquivo é texto UTF-8. UTF-8 com BOM é aceito e o BOM é removido antes da leitura.
- O separador é ponto e vírgula `;`. A leitura considera também uma vírgula como separador somente quando o arquivo não contiver ponto e vírgula no cabeçalho.
- O cabeçalho é obrigatório e usa exatamente estes nomes em inglês: `building,floor,name,type,capacity`.
- Os campos são separados por delimitador CSV, podem usar aspas quando necessário e não podem conter quebras de linha.
- Cada linha inicia em 1 após o cabeçalho. `número da linha` no relatório usa a posição física no arquivo, começando em 2 para o primeiro registro.
- Cabeçalho extra, ausente ou escrito com outra grafia torna o arquivo inválido.
- `building`: obrigatório, texto normalizado por remoção das pontas e redução de espaços internos. Máximo de 100 caracteres.
- `floor`: obrigatório, inteiro decimal sem sinal, inclusive negativo para subsolos. Não aceita `1.5`, espaço interno ou letras. Intervalo aceito: -10 a 100.
- `name`: obrigatório, texto normalizado por remoção das pontas e redução de espaços internos. Máximo de 100 caracteres.
- `type`: obrigatório e limitado a `classroom`, `lab`, `study_room` ou `auditorium`.
- `capacity`: obrigatório, inteiro positivo sem sinal entre 1 e 1000.
- Valores vazios, strings só com espaços, células omitidas e colunas após o cabeçalho não correspondem a campos válidos.
- Antes da validação, texto é convertido para Unicode NFC. Espaços ASCII e Unicode equivalentes nas pontas e no interior são colapsados em um único espaço ASCII.
- Para comparação de unicidade, `building` e `name` são comparados em caixa neutra e sem diacríticos: `CIVT`/`civt` e `A204`/`á204` são equivalentes. A primeira grafia válida registrada no arquivo é preservada.
- O banco também impõe unicidade em `building + name`. A operação rejeita conflitos existentes com a mesma chave normalizada.
- Uma linha não pode repetir outra chave já válida no mesmo arquivo. A primeira ocorrência é mantida; a repetição posterior recebe “Linha X: duplicata de prédio e nome neste arquivo; use X como referência da primeira ocorrência”.
- Ausentes ou valores desconhecidos não recebem capacidade ou tipo presumidos. São ignorados ou bloqueados e entram no relatório com a linha e o motivo.
- Linhas vazias são ignoradas pelo relatório e não contam como criadas, atualizadas ou inválidas.

## Política de importação

- Toda a importação é pré-validada antes de qualquer gravação.
- Se houver erros e a confirmação explícita não estiver presente, nenhuma linha é gravada e a resposta mostra todas as linhas inválidas.
- Apenas uma confirmação explícita do usuário permite aplicar as linhas válidas e ignorar as inválidas. O resumo informa criadas, atualizadas e ignoradas/inválidas com o motivo.
- Uma reimportação com a mesma chave normalizada atualiza `building`, `floor`, `name`, `type`, `capacity` e mantém `is_active`. Não cria duplicata.
- Importações sem mudanças relevantes são ignoradas como “sem alteração”, sem alterar `updated_at`.
- Falhas de banco ou de arquivo devem ser transacionais: nenhuma importação é parcialmente escrita.
- O relatório não revela dados além das linhas do arquivo enviado.

## Regras de negócio

- R1: somente usuário admin cria, edita, desativa e reativa salas. Usuário sem perfil recebe 403.
- R2: sala possui `building`, `floor`, `name`, `type`, `capacity` e `is_active`.
- R3: `capacity` é inteiro positivo; `building` e `name` são obrigatórios e normalizados; `floor` é inteiro.
- R4: `type` aceita somente `classroom`, `lab`, `study_room` ou `auditorium`.
- R5: o par normalizado `building + name` é único no cadastro e no mesmo CSV.
- R6: desativar uma sala não remove o registro nem os relacionamentos históricos.
- R7: apenas salas ativas aparecem em criação e edição de turmas e horários.
- R8: registros históricos mostram a sala referenciada mesmo quando ela está inativa.
- R9: desativar deixa de oferecer a sala, mas não cancela turmas ou horários existentes.
- R10: reativar devolve a sala às opções futuras.
- R11: a listagem é paginada de 15 em 15, ordenada por prédio, nome e contém filtros por prédio e tipo.
- R12: se um prédio ou tipo não tiver resultados, a tela mantém os filtros e mostra estado vazio.
- R13: telas novas devem ser utilizáveis em 375px.

## Cenários

```gherkin
Cenário: Admin importa o levantamento
  Dado que estou logado como admin
  E que o CSV da SLOT-12 segue o contrato desta spec
  Quando importo o arquivo
  Então cada chave válida vira uma sala
  E vejo criadas, atualizadas e ignoradas com o motivo

Cenário: Importação não grava pela metade
  Dado que estou logado como admin
  E que o CSV contém ao menos uma linha inválida
  Quando envio o arquivo sem confirmação
  Então nenhuma sala é gravada
  E vejo o número de cada linha inválida e seu motivo

Cenário: Importação parcial exige confirmação
  Dado que o relatório contém linhas válidas e inválidas
  Quando confirmo explicitamente a importação
  Então as linhas válidas são aplicadas
  E as inválidas são ignoradas no resumo

Cenário: Reimportar atualiza sem duplicar
  Dado que “CIVT A204” existe com capacidade 30
  Quando importo um CSV em que “CIVT A204” tem capacidade 40
  Então a sala é atualizada para capacidade 40
  E não existe segunda sala com o mesmo prédio e nome

Cenário: CSV contém duplicidade normalizada
  Dado que o CSV contém " CIVT " e "Á204" na primeira linha
  E contém "Civt" e "A204" na segunda linha
  Quando valido o arquivo
  Então a segunda linha é reportada como duplicata
  E nenhuma gravação é feita sem confirmação

Cenário: Admin cria uma sala
  Dado que estou logado como admin
  Quando cadastro CIVT, andar 2, A204, classroom e capacidade 40
  Então a sala aparece na lista
  E vejo “Sala salva com sucesso!”

Cenário: Prédio e nome duplicados
  Dado que CIVT A204 existe
  Quando tento cadastrar CIVT com nome A204
  Então vejo “Já existe uma sala com este prédio e nome”

Cenário: Desativar uma sala
  Dado que CIVT A204 existe e está ativa
  Quando desativo a sala
  Então ela não aparece nas opções novas de turmas e horários
  E continua visível nos registros históricos que já a referenciam

Cenário: Reativar uma sala
  Dado que CIVT A204 está inativa
  Quando reativo a sala
  Então ela volta às opções novas de turmas e horários

Cenário: Quem não é admin não acessa
  Dado que estou logado como professor
  Quando abro /admin/salas
  Então recebo um erro 403
```

## Respostas à revisão QA SLOT-37

- O cabeçalho, o separador, a encoding e os campos estão fixados no contrato acima.
- Campos ausentes e valores desconhecidos são erros, não recebem default de capacidade ou tipo.
- Espaços são normalizados e acentos são considerados para comparação de chave.
- CSV duplicado no mesmo arquivo é reportado com números de linha.
- Importação nunca escreve antes da pré-validação; sem confirmação, erros bloqueiam toda a gravação.
- Atualização por reimportação usa a mesma chave normalizada e não duplica.
- Desativação faz soft UX: preserva o registro e os IDs referenciados.

## Critérios de aceite

- [ ] Existe a tabela `rooms` com os campos exigidos e unicidade de `building + name`.
- [ ] O admin cria, edita, desativa e reativa salas.
- [ ] A lista é paginada e filtra por prédio e tipo.
- [ ] A importação valida e resume todas as linhas conforme o contrato.
- [ ] Reimportação atualiza sem duplicar.
- [ ] Turmas e horários oferecem somente salas ativas em novas escolhas.
- [ ] Turmas e horários históricos mantêm a referência da sala desativada.
- [ ] Há testes de feature para CRUD, filtros, importação, duplicidade, normalização e desativação.

## Fora do escopo

- Reserva de sala da SLOT-22.
- Busca de salas livres por capacidade e período.
- Exclusão física de sala.
- Integração do CSV com um processo externo ou automático.
