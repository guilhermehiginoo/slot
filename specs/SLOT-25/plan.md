# Plano · SLOT-25

## Seed

- `SlotSeeder`: cada linha recebe a sala (`[prédio, nome]`) ou `null`; com sala, grava `room_id` e `location = "<prédio> <nome>"`. Monitor/IMD0030 T02 → CIVT A204; Monitor/IMD0041 → CIVT A303; João → nPITI Sala 101; Camila → CIVT A204 (sexta); Marina → Google Meet.
- `RoomReservationSeeder` novo, depois do `SlotSeeder`: João reserva nPITI Sala 101 no próximo sábado, 9h–11h; Monitor reserva CIVT A303 na próxima quinta, 14h–16h. Pula o monitor que já tem reserva futura (R5).
- `ConversationSeeder`: conversa Lucas ↔ João (pergunta e resposta). A não lida do monitor já vem das mensagens do `student@` sem `read_at`. O `firstOrCreate` da conversa e o "pula se já tem mensagens" garantem R5.

## README

- "Funcionalidades" com uma tabela por papel (Aluno, Monitor, Professor, Admin) e a chave do card; tabela de contas de demonstração com senha `password`.

## Testes

`tests/Feature/Database/DatabaseSeederTest`, um teste por cenário da spec.
