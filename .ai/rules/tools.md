---
paths:
  - 'resources/views/marketing/tools/**'
---

# Tools

## Free tools are server-computed GET forms
Each /tools page (ToolsController, services in app/Services/Tools) computes its result in PHP from the query string so it works without JS and every result is a link; `resources/js/marketing/tool-form.ts` only re-fetches the page and swaps `[data-tool-result]` — never duplicate the arithmetic in TS. Bad input is clamped or explained, never a 422. Wrap pages in `<x-tools.page>` and register new tools in `ToolCatalog` (feeds /tools, the "more tools" strip and the sitemap). The log-levels OTel column comes from `Ingest\LogSeverity::numberForText()`, never typed in. The cost calculator's defaults are Datadog list prices checked 2026-10-09 — re-check before editing the copy.

## Tool copy is data in lang, numbers go through ToolText
Every tool has one file, `lang/{locale}/tools/{tool}.php`; `frame.php` is shared and `catalog.php` holds the names and summaries. The explainer is a list of blocks (`h2`, `p`, `ul`, `code`, `head` with `rows` or `table`) rendered by `<x-tools.prose>`: code and computed rows are passed in by name, and links are written with the English URL. Print numbers, money, sizes and durations with `App\Services\Tools\ToolText`, which follows the locale; `frame.billion` means 10^9. Form actions use `public_route()`, so `tool-form.ts` stays in the page's language. A new tool needs its route in the localized closure and its name in `config/locales.php`, plus its files in every language.
