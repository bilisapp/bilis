---
paths:
  - resources/views/components/public/head.blade.php
---

# Public

## Canonical, robots and sitemap are rendered, not static
The shared public head emits `<link rel="canonical">` built from `config('app.url')` + path (no query, no request host), and takes an optional `robots` prop (styleguide passes `noindex, follow`). `app.blade.php` (the Inertia root: app + auth screens) is `noindex, nofollow`. `/robots.txt` and `/sitemap.xml` are routes in `SitemapController` (there is no `public/robots.txt`, it would shadow the route) so a self-hosted instance advertises its own origin; add new public pages to the sitemap there.

## Languages: PublicPages is the one authority
English is at the root; es, de and fr are at literal prefixes (`/es/pricing`, route `es.pricing`), registered from one closure in `routes/web.php` and served by `public.locale:{locale}` (`SetPublicLocale`), which reads nothing about the visitor and restores the previous locale. English-only public routes carry `public.locale:en` too. `config/locales.php` lists the locales and which static pages have translations; a post or term exists where its file does (`resources/{blog,glossary}/{locale}/`, same file name as the English original). `App\Services\Localization\PublicPages` answers which languages a page has, its URL and its hreflang set, for the head, the footer switcher, the sitemap and every link. A page without a translation is a 404 under the prefix, never English text.

Link to public pages with `<a {{ public_href('tools.uptime') }}>` or `public_route()`, never `route()`: they fall back to English and then add `hreflang="en"`. Our own HTML strings go through `public_html()`; translated markdown and strings keep the English path and are rewritten. JSON-LD URLs are `StructuredData::canonical(public_route(…))`; only the Organization, WebSite and SoftwareApplication ids are shared by all languages. Strings: `lang/{locale}/public/*.php` (`chrome` is the header, footer and layout defaults) with the same keys and `:placeholders` as English, held to it by `tests/Feature/Localization`. A new page that should be translatable goes in the closure and in `locales.pages`.

## Machine-readable routes are cookie-free and public; HTML is neither
`/robots.txt`, `/sitemap.xml`, `/llms.txt`, `/blog/feed.xml` and `/docs/**.md` drop the `$stateful` middleware in `routes/web.php` and send `Cache-Control: public`. Every absolute URL in them goes through `StructuredData::canonical()`/`url()`, never the request host: a spoofed Host would otherwise be cached for everyone. HTML pages stay private — they carry a CSP nonce, a session cookie and a login-dependent header. Never branch on user agent. Pinned by `tests/Feature/PublicCachingTest.php`.
