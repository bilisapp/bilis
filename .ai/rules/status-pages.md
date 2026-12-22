---
paths:
  - 'app/Services/StatusPages/**'
  - 'app/Models/StatusPage*.php'
  - 'app/Http/Controllers/*StatusPage*.php'
  - 'app/Http/Requests/StatusPages/**'
  - 'resources/views/status/**'
  - 'resources/js/pages/status-pages/**'
  - 'app/Http/Middleware/ServeStatusPageDomain.php'
  - 'app/Http/Controllers/Api/TraefikStatusDomainsController.php'
---

# Status Pages

## A status page is written for strangers and must survive a change of host
`StatusPageReport` is the only source for the public views: it never carries a check's own name, URL, status code, error message or milliseconds. Build every absolute link with `StatusPage::publicUrl()`, never `route()`/`url()`/the request host, and keep the public routes free of session and cookies: custom domains depend on both (specs/status-pages.md). The page is the customer's, so it deliberately does not use `<x-public.*>` chrome. Down = an open incident, never `state`; degraded is not shown; no recent verdict is "unknown", never up. Any write that changes a page must call `StatusPageReport::forget()`.

## On a customer's domain only the status page exists, and DNS silence changes nothing
`ServeStatusPageDomain` is global and answers before the router; never turn it into a route filter, or login appears on customers' hosts. `DomainDns` returns null for "no answer" and `[]` for "no record": only `[]` may count against a verified domain. Traefik parses `/api/internal/traefik/status-domains` as YAML and keeps its last configuration on any error, so keep `JSON_UNESCAPED_SLASHES`, never send an empty `routers`, and always send the middleware (otherwise the last removed domain stays routed). `verified_host` goes into a Traefik rule: anything that writes it must have passed `StatusPageDomainRequest::HOST`. Read links through `StatusPage::publicUrl()` with `domain` eager loaded.
