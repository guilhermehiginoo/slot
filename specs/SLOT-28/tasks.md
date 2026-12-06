# Tasks · SLOT-28

- [x] T1 · Registrar e corrigir presença com autorização e limites de horário.
    - Teste primeiro: RecordAttendanceTest, cobrindo registro, correção/repetição, rejeições e preservação da avaliação antes da marcação.
    - Arquivos: BookingPolicy, RecordAttendanceRequest, RecordAttendance, AttendanceController@update e routes/web.php.
- [x] T2 · Listar atendimentos encerrados com marcação por item e dados fictícios idempotentes.
    - Teste primeiro: PastAttendanceTest para filtro, privacidade e paginação; DatabaseSeederTest para exemplos e idempotência.
    - Arquivos: AttendanceController@index, página/card de presença, tipos, navegação e AttendanceSeeder.
- [ ] T3 · Exibir os totais por monitor na turma do professor.
    - Teste primeiro: AttendanceTotalsTest para isolamento, zero, correção, cancelamento e acesso negado.
    - Arquivos: ClassMonitor, Professor/ClassGroupController, tipo ClassMonitor e página da turma.
- [ ] T4 · Conferir integração, teclado e tela em 375 px.
    - Testes: CI e build; marcar, corrigir, recarregar e conferir o total do professor no navegador, preservando a lista futura e avaliações anônimas.
    - Arquivos: qa.md e critérios de aceite; evidências fora do repositório de produto.
