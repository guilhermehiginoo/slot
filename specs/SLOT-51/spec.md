# SLOT-51 · Preview do link do Slot no WhatsApp

Card: https://slotgestao.atlassian.net/browse/SLOT-51
Tipo: Enhancement · Branch: `enhancement/SLOT-51-preview-whatsapp` · Base: `develop`
Aprovado por: Guilherme Higino

## Objetivo

Quando alguém compartilha o link do Slot no WhatsApp, o preview mostra o nome, uma descrição e a imagem do Slot, e não o padrão "Laravel".

## Regras

- R1: o HTML de qualquer página traz as meta tags Open Graph (`og:title`, `og:description`, `og:image`, `og:url`, `og:site_name`) e a `description`, já no HTML do servidor, porque o WhatsApp não roda JavaScript.
- R2: a imagem fica em `public/og-image.png`, com 1200×630 e menos de 300 KB, e a tag aponta para ela por URL absoluta.
- R3: o preview é o mesmo para todas as páginas.
- R4: em produção, `APP_NAME=Slot` no ambiente do Laravel Cloud (configuração, não código).

## Fora do escopo

- Preview diferente por página (exigiria SSR do Inertia).
