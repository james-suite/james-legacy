---
id: roadmap
title: Módulos ativos
description: Módulos e capacidades implementadas no James V1.9.2 (série 1.x).
type: overview
status: observed
visibility: public
tags: módulos, produto
related: home, funcionalidades, contribuicao
source_refs: https://github.com/james-suite/james-legacy/blob/master/README.md
---

Visão geral dos módulos já implementados no James na release atual [`V1.9.2`](https://github.com/james-suite/james-legacy/releases/tag/V1.9.2) (série `1.x`).

## Módulos Ativos

- **Core / Fundação**: Autenticação headless (Fortify), tema claro e escuro, tipografia **Inter Variable** self-hosted com `tabular-nums`, Command Palette (`Ctrl+K`), componentes customizados (`<x-select>` pesquisável com bottom-sheet no mobile, `date-picker` e `date-range-picker`), travamento global de rolagem em overlays e pipeline automatizado de deploy (`app:update`).
- **Contatos & Grupos**: Gestão centralizada de pessoas e grupos de divisão, avatares no disco privado (MediaLibrary) e anotações em Markdown.
- **Financeiro**: Gestão de contas, cartões de crédito, ciclo de vida de faturas com exportação em PDF (`DomPDF`), transações com status tipados (`TransactionStatus`), recorrências automáticas, importação de NFC-e via leitura local de QR Code (`zxing-wasm`), tags com cores e ícones dinâmicos e relatórios analíticos (Evolução de Saldo e Diagrama de Sankey).
- **Acertos**: Divisão de despesas individuais e em grupo (Eu Devo/Me Devem) com arredondamento justo para cima quando o usuário não participa (`include_me = false`), liquidação, arquivamento, filtros de busca e data no histórico e grupos, e integração opcional com o fluxo financeiro.
- **Notificações & Telegram**: Pipeline de notificações multi-canal (Database, Telegram Bot e E-mail) com níveis de alerta, metadados estruturados e contador em tempo real.
- **Auditoria & Logs**: Rastreabilidade completa de alterações em models de negócio (Spatie Activitylog) com visualizador de diffs de valores e identificação de rotinas automáticas.

O planejamento de novos módulos fica exclusivamente na [documentação da versão 2.0](https://james-suite.github.io/docs/).
