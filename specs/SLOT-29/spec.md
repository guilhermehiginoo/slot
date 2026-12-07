# SLOT-29 · Caixa de entrada e mensagens não lidas

Card: https://slotgestao.atlassian.net/browse/SLOT-29

Tipo: História · Branch: `feature/SLOT-29-caixa-de-entrada` · Base: `develop`

Aprovado por: Adrian Felipe Bandeira da Silva (aprovação na conversa)

## Objetivo

Permitir que cada usuário acompanhe suas conversas e identifique mensagens novas.

## Critérios de aceite

- [ ] **Mensagens** lista as conversas do usuário da mais recente para a mais antiga, com nome da outra pessoa, prévia da última mensagem e contador de não lidas.
- [ ] O item **Mensagens** do menu lateral mostra o total de mensagens não lidas.
- [ ] Abrir uma conversa marca como lidas as mensagens recebidas nela. Os indicadores da conversa e do menu são atualizados.
- [ ] Uma mensagem recebida com a conversa aberta aparece em poucos segundos sem recarregar a página.
- [ ] Em 375 px, a caixa de entrada e a conversa são telas separadas.

## Cenários

1. Ao abrir o app depois de receber uma mensagem, o destinatário vê um indicador em **Mensagens**.
2. Ao abrir uma conversa com duas mensagens não lidas, o contador dela vai a zero.
3. Ao receber uma mensagem com a conversa aberta, o destinatário vê a mensagem sem recarregar a página.

## Suposições para aprovação

- O total conta mensagens recebidas ainda não lidas. Mensagens próprias e conversas de terceiros ficam fora da contagem.
- Mensagens novas exibidas na conversa aberta são marcadas como lidas.
- Atualizar por polling atende ao escopo. A integração com Reverb fica como melhoria opcional.
- Os critérios foram extraídos do backlog versionado.
