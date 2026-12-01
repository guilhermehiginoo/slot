# Plano · SLOT-16

## Backend

- Adicionar a rota `bookings.destroy` para cancelar o agendamento pelo identificador. Autorizar pela `BookingPolicy`, restringindo a operação ao dono do registro.
- Usar uma ação de cancelamento para consultar o prazo configurável, verificar se o agendamento está confirmado e comparar o início do horário com o instante atual. Permitir o cancelamento no limite exato e devolver um erro de validação após o prazo.
- Atualizar o status do registro existente para `BookingStatus::Cancelled`. Condicionar a atualização ao status confirmado para que duas requisições não confirmem o cancelamento do mesmo registro.
- Reutilizar a contagem de agendamentos ativos da SLOT-15 para liberar a vaga. Manter o registro na listagem e usar o rótulo de status que ela já apresenta.

## Frontend

- Acrescentar a ação **Cancelar agendamento** aos agendamentos confirmados em **Meus agendamentos**. Usar o componente de confirmação do projeto, a rota gerada pelo Wayfinder e o tratamento de erros do Inertia.
- Conferir o diálogo, os feedbacks e a atualização da listagem em 375 px.

## Testes

| Cenário               | Cobertura                                                                                                     |
| --------------------- | ------------------------------------------------------------------------------------------------------------- |
| Cancelar a tempo      | O status muda, o histórico mantém o registro e uma segunda pessoa consegue reservar a vaga.                   |
| Cancelar tarde demais | A tentativa falha com a mensagem do prazo e o status continua confirmado.                                     |
| Configuração e limite | O prazo padrão é de duas horas, o limite exato é aceito e uma configuração diferente altera o prazo aplicado. |
| Autorização e estado  | Outro usuário não pode cancelar o agendamento. Um registro cujo status já não é confirmado permanece intacto. |
