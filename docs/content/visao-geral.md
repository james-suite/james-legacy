---
id: visao-geral
title: Visão geral
description: Origem, objetivos e escolhas que definem o James como um Life OS pessoal.
type: overview
status: observed
visibility: public
tags: produto, contexto, stack
related: home, funcionalidades, tecnologias, roadmap
source_refs: https://github.com/james-suite/james-legacy/blob/master/README.md, https://github.com/james-suite/james-legacy/blob/master/composer.json, https://github.com/james-suite/james-legacy/blob/master/package.json
---

## O que é o James

O James é um ERP pessoal e auto-hospedado. A proposta é manter uma fonte única de verdade para informações que normalmente ficam espalhadas entre planilhas e aplicações: contatos, finanças e acertos de despesas.

O projeto segue uma filosofia opinativa (*Omakase*): as funcionalidades são priorizadas de acordo com o fluxo de trabalho do próprio projeto. Esta documentação cobre a série `1.x` na release atual [`V1.9.2`](https://github.com/james-suite/james-legacy/releases/tag/V1.9.2), apenas com módulos já implementados; o planejamento de novos módulos fica na [versão 2.0](https://james-suite.github.io/docs/).

## Escolhas técnicas

- **Back-end:** PHP 8.5 e Laravel 13.
- **Autenticação:** Laravel Fortify com views Blade próprias.
- **Interface:** Blade, Alpine.js, Tailwind CSS v4 e fonte **Inter Variable** (self-hosted).
- **Banco de dados:** PostgreSQL, incluindo `unaccent` e `pg_trgm` para buscas.
- **Visualizações:** Apache ECharts integrado por JavaScript.
- **Arquivos privados:** Spatie Media Library em discos privados para avatares e comprovantes.
- **Exportação e leitura:** Laravel DomPDF para faturas em PDF e `zxing-wasm` para leitura local de QR Code de NFC-e.

Os detalhes e as referências de implementação estão em [Stack e tecnologias](doc:tecnologias) e no [mapa de arquitetura](doc:arquitetura).

## Como ler esta documentação

Todas as páginas desta versão descrevem funcionalidades já implementadas e decisões registradas. O conteúdo técnico aponta para arquivos do repositório da aplicação sempre que uma afirmação depende da implementação.
