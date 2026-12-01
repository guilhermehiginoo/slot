# Plano · SLOT-32

- Migrar `class_monitor` para um identificador incremental, mantendo os dados e a unicidade por turma e usuário. Filtrar vínculos arquivados nas relações existentes e reativar o mesmo vínculo no aceite de um novo convite.
- Criar `monitor_reviews` com UUID, vínculo, mês, nota e comentário, com índice por vínculo e mês e sem timestamps.
- Agregar avaliações no banco dentro da janela da spec. Projetar somente médias e quantidades qualificadas para o professor. Buscar comentários em ordem aleatória e somente para vínculos autorizados do monitor.
- Expor Minhas avaliações na navegação de monitores ativos e acrescentar a média à lista de monitores da página da turma.
- Testar os quatro cenários do Jira, limites de mês, isolamento por vínculo, anonimato e preservação do histórico ao remover e reativar um monitor.
