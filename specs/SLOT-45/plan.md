# Plano · SLOT-45

- No `branch-name.yml`, trocar o `*)` que recusa tudo por um caso para branches de card (`feature|enhancement|bugfix|chore` com a chave), que valida a origem com o mesmo padrão e recusa `hotfix/*`. O restante continua no `*)`.
- No `tests.yml`, adicionar `feature/*`, `enhancement/*`, `bugfix/*` e `chore/*` em `pull_request.branches`. O filtro do GitHub olha o destino da PR, então o push continua sem disparar o CI.
- Conferir as regras rodando o script do workflow localmente com combinações de origem e destino.
- No AGENTS.md, acrescentar a PR empilhada na seção de branches e na descrição dos workflows.
