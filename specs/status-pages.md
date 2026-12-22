# Public status pages: specification

Status: built 2026-12-22. Uptime itself is `specs/uptime.md`.

## What it is

A page at `/status/{slug}` that tells a team's customers whether its services work. It answers in
one sentence, draws the last two hours of checks (an outage is a gap), shows what the team wrote,
90 days per service, and past outages.

## Decisions

- **Built for strangers.** Public names only. Never a check's name, URL, status code, error or
  response time in milliseconds; the trace is relative to the service's own median.
- **Down means an open incident**, the same thing uptime % counts, not the check's `state`.
- **Degraded is not shown.** It is often one probe's network.
- **Never "working" without a recent verdict.** Paused, unknown, or not judged for
  max(10 min, 3 intervals) reads "Not checked", so a stopped evaluator cannot promise all is well.
- **One outage per cause, roughly.** Incidents starting within five minutes of the first are grouped.
  An update belongs to an incident, so it survives any change to the grouping.
- **Up without ClickHouse.** Everything but the trace comes from the app database.
- **The customer's page, not a Bilis one:** no public chrome, analytics, social card or icon.
- Signatures are typed, never taken from the account.

## Custom domains (built 2026-12-22)

One domain per page (`status_page_domains`). Traefik polls Bilis for the verified ones with its HTTP
provider, routes them and gets their certificates; nothing is redeployed per customer.

**Stages.** Waiting → verified (`verified_at`, Traefik routes it) → live (`live_at`, https answered
with this page's token). `status-pages:check-domains` runs every minute; a domain is due each minute
in its first hour, then every ten minutes, hourly once live. An unverified one is left alone after 7 days.

**Decisions**

- **Two records.** The CNAME (or, where it is flattened, only our own addresses) says traffic comes
  here; the TXT says who asked. Without the TXT, a CNAME somebody forgot could be claimed by any team.
- **A claim is not a reservation.** `host` is not unique, `verified_host` is. A proven name moves to
  another page only when its holder's TXT is gone or its team is deleted.
- **No answer is not a no.** A failed lookup never changes a verified domain.
- **Records gone:** links return to the Bilis address at once, the route stays 72 h, then the domain is
  switched off and the person who added it and the team owner are emailed.
- **`ServeStatusPageDomain` runs before the router**, so login, the app and the API do not exist on a
  customer's host. No HSTS there: `includeSubDomains` would bind the customer's other sites.
- **Redirects to the domain are 302**, because the domain can be taken away again.
- **An unpublished page keeps its route** (404), so publishing again needs no new certificate.

**Traefik facts, tested on 3.8.3**

- The response is parsed as YAML: JSON's escaped `\/` is an error, hence `JSON_UNESCAPED_SLASHES`.
- An empty `routers` element is an error too, and after any error Traefik keeps the last good
  configuration. So the element is left out and one middleware is always sent, or the last domain
  removed would stay routed. The same rule is why Bilis restarting drops nobody.

### Turning it on

1. A DNS name for customers to point at (`pages.example.com`), resolving **directly** to the server
   Traefik runs on. Not through Cloudflare's proxy, which refuses customers' domains.
2. On the web, Horizon and scheduler containers (`openssl rand -hex 32` for the token):

       BILIS_STATUS_DOMAINS_TARGET=pages.example.com
       BILIS_STATUS_DOMAINS_TRAEFIK_TOKEN=<token>
       BILIS_STATUS_DOMAINS_TRAEFIK_SERVICE=https-0-<application uuid>@docker

   The service is the one in the web application's Traefik labels
   (`traefik.http.services.<name>.loadbalancer…`) plus `@docker`, or a URL Traefik can reach.
   Entry points and resolver default to Coolify's (`http`, `https`, `letsencrypt`).
3. Traefik's static configuration (Coolify: Server → Proxy), then restart the proxy:

       - '--providers.http.endpoint=https://<bilis>/api/internal/traefik/status-domains'
       - '--providers.http.headers.Authorization=Bearer <token>'
       - '--providers.http.pollInterval=10s'

   The resolver must use the HTTP challenge (Coolify's default). A DNS challenge cannot answer for a
   customer's zone.

## Out

Subscribers by email or SMS, logos and themes, scheduled maintenance, components without a check.
