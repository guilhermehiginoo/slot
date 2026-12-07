# SLOT-20 · Mensagens diretas

Card: https://slotgestao.atlassian.net/browse/SLOT-20
Tipo: História · Branch: `feature/SLOT-20-mensagens-diretas` · Base: `develop`
Aprovado por: Guilherme Higino (pediu no chat, em 03/12/2026, para iniciar e finalizar o card com as recomendações da entrevista)

## Objetivo

O aluno tira dúvida com um monitor ou professor dentro do Slot, sem passar o WhatsApp. A conversa começa no perfil público da SLOT-23. A conversa é em tempo real, por websocket (Laravel Reverb). A caixa de entrada e as mensagens não lidas são da SLOT-29.

A SLOT-23 ainda está no PR #26, por isso esta branch sai da branch dela.

## Regras de negócio

- R1: A conversa é sempre entre duas pessoas, sem grupos. Cada par de pessoas tem no máximo uma conversa: começar de novo, de qualquer um dos dois lados, reabre a conversa que já existe.
- R2: Só dá para começar uma conversa com quem aparece na busca de pessoas da SLOT-23 (professor ou monitor do semestre atual). Ninguém começa conversa consigo mesmo. Quem começa pode ter qualquer papel (aluno, professor ou admin).
- R3: Na conversa que já existe, os dois participantes leem e escrevem sempre, mesmo que o outro deixe de ser público (por exemplo, monitor removido).
- R4: Só os dois participantes leem ou escrevem na conversa. Qualquer outra pessoa recebe 403, inclusive o admin.
- R5: A mensagem é texto puro, obrigatória, com até 2000 caracteres. Aparece com as quebras de linha e é sempre escapada na tela, nunca renderizada como HTML.
- R6: A página da conversa mostra o nome da outra pessoa, com link para o perfil se ela for pública, e as mensagens em ordem cronológica. Cada mensagem mostra o texto, o horário (fuso America/Fortaleza) e se é minha ou da outra pessoa.
- R7: A página mostra as 50 mensagens mais recentes. O link "Mensagens anteriores" pagina para trás.
- R8: Ao enviar, a página mostra a mensagem nova e o campo fica vazio.
- R9: O botão "Enviar mensagem" aparece no cabeçalho do perfil da SLOT-23, exceto no próprio perfil. A tela funciona com 375px.
- R10: Com a conversa aberta, a mensagem da outra pessoa aparece em poucos segundos, sem recarregar, por websocket (Laravel Reverb), num canal privado que só os dois participantes ouvem. O canal só avisa; o conteúdo vem do servidor.

## Cenários

```gherkin
Cenário: Começar uma conversa pelo perfil
  Dado que estou no perfil do monitor João
  Quando clico em "Enviar mensagem"
  Então abre uma conversa com o João
  E consigo mandar uma mensagem para ele

Cenário: Reabrir a conversa existente
  Dado que já tenho uma conversa com o João
  Quando o João clica em "Enviar mensagem" no meu perfil ou eu clico de novo no perfil dele
  Então abre a mesma conversa, sem criar outra

Cenário: Aluno não puxa conversa com aluno
  Dado que o Pedro é um aluno que não é monitor
  Quando tento começar uma conversa com o Pedro
  Então a conversa não é criada

Cenário: Responder em conversa existente
  Dado que o João deixou de ser monitor e já conversava com a Maria
  Quando a Maria responde na conversa
  Então a mensagem é enviada

Cenário: Privacidade
  Dado uma conversa entre a Maria e o João
  Quando o Pedro abre a URL dela
  Então ele recebe um erro 403

Cenário: Mensagem chega em tempo real
  Dado que a Maria está com a conversa com o João aberta
  Quando o João envia uma mensagem
  Então ela aparece para a Maria em poucos segundos, sem recarregar a página

Cenário: Canal privado
  Dado uma conversa entre a Maria e o João
  Quando o Pedro tenta ouvir o canal dela
  Então ele é recusado

Cenário: Mensagem inválida
  Quando envio uma mensagem vazia ou com mais de 2000 caracteres
  Então vejo o erro e nada é enviado
```

## Critérios de aceite

- [ ] Só conversas entre duas pessoas (sem grupos). Começar uma conversa com quem você já conversa reabre a conversa existente.
- [ ] Qualquer pessoa pode começar uma conversa com um professor ou monitor. Um aluno não pode começar uma conversa com um aluno comum, mas pode responder em uma conversa que já existe.
- [ ] Só os dois participantes leem ou escrevem na conversa.
- [ ] Mensagens são texto puro, até 2000 caracteres, escapadas na renderização.
- [ ] A página da conversa mostra as mensagens em ordem e atualiza ao enviar.
- [ ] Mensagens novas aparecem para quem está com a conversa aberta sem recarregar, por websocket (Laravel Reverb).

## Fora do escopo

- A página "Mensagens", o contador de não lidas e o indicador no menu: SLOT-29.
- Conversa iniciada por professor ou monitor com aluno comum.
- Editar ou apagar mensagem, anexos e notificação por e-mail.

## Decisões

- Com quem dá para começar conversa → só com quem é público na busca de pessoas; responder é sempre permitido (Guilherme)
- Como o destinatário acha a conversa → pelo botão no perfil ou pela URL; a lista fica na SLOT-29 (Guilherme)
- Pessoa que deixa de ser pública → a conversa existente continua aberta para os dois (Guilherme)
- Histórico → 50 mais recentes, com "Mensagens anteriores" (Guilherme)
- Admin → não lê conversa dos outros (Guilherme)
- Tempo real → websocket com Laravel Reverb nesta história; o critério sai da SLOT-29 (Guilherme)
- Branch → sai da branch da SLOT-23, que ainda não foi mergeada (Guilherme)

## Suposições

- Os caminhos são `POST /pessoas/{user}/conversas` (começar), `GET /mensagens/{conversation}` e `POST /mensagens/{conversation}/mensagens`.
- A conversa guarda o par com o menor id primeiro, e um `unique` no par garante a R1.
- O evento é transmitido na hora (`ShouldBroadcastNow`), sem depender de worker de fila; em produção, o servidor do Reverb precisa estar rodando (SLOT-25).
- O `updated_at` da conversa muda a cada mensagem, para a SLOT-29 ordenar a caixa de entrada.
- O cenário "Reabrir a conversa existente" detalha o critério de aceite do card e foi acrescentado ao card.
