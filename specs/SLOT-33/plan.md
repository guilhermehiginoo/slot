# Plano · SLOT-33

- Criar `monitor_review_receipts` com chaves estrangeiras para `users` e `class_monitor`, mês com sete caracteres e índice único por usuário, vínculo e mês. Não alterar `monitor_reviews`.
- Adicionar autorização de criação que confirma um agendamento do aluno, não cancelado, no mês corrente de `America/Fortaleza`, com horário encerrado e monitor/turma correspondentes.
- Criar um FormRequest para validar nota e comentário e uma Action que revalida elegibilidade e duplicidade, bloqueia concorrência por aluno e grava recibo e avaliação anônima na mesma transação.
- Adicionar endpoint de criação ligado ao agendamento e expor na listagem somente avaliações atualmente elegíveis. Usar Wayfinder e flash Inertia conforme os padrões existentes.
- Criar formulário responsivo com opções de nota, comentário limitado a 500 caracteres e confirmação explícita de anonimato e impossibilidade de edição ou exclusão.
- Criar testes de feature para envio e anonimato, duplicidade mensal, nova avaliação após virada do mês e tentativa inelegível; executar testes, Pint e build frontend.
