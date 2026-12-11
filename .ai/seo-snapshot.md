# SEO Snapshot

**Snapshot date:** 2026-12-10
**Source:** OpenSEO (project `bilis.app`, id `7e90b0e8-8d5c-49d4-8717-b07e1df4c2d9`, US/en): keyword metrics, weekly desktop rank tracker (34 keywords, last checked 2026-12-05), site audit (63 pages, 2026-12-10); Google Search Console (`sc-domain:bilis.app`, 2026-09-07 → 2026-12-07)
**Refreshed by:** the owner locally with `/seo-refresh` (OpenSEO and Search Console are not reachable from cloud runs)

This file is the growth loop's only view of search data. Treat it as read-only: if it looks stale or wrong, say so in the run note instead of editing it. When it's older than 21 days, flag "SEO snapshot is stale, please run /seo-refresh" in your report.

All volumes are US monthly searches (Google Ads-derived). **Close variants share one number, so never add them up.** KD = keyword difficulty 0–100. Volumes are measurements from 2026-12-10: never invent or extrapolate one.

---

## 1. Search Console

Totals are summed from the per-page rows.

| Window | Clicks | Impressions |
|---|---|---|
| Last 28 days (2026-11-10 → 12-07) | 15 | 1,680 |
| Previous 28 days (2026-10-13 → 11-09) | 14 | 1,144 |
| Last 3 months (2026-09-07 → 12-07) | 36 | 3,124 |

Impressions are up 47% and clicks are flat: Google shows us for more queries, mostly on page 3. A falling average position here partly means new, weaker rankings, not lost ones.

| Page | Clicks 28d | Impr. 28d (prev.) | Pos. 28d (prev.) | Impr. 3 mo |
|---|---|---|---|---|
| /tools/timestamp-converter | 4 | 774 (639) | 22.3 (17.6) | 1,415 |
| /tools/traceparent | 8 | 170 (129) | 22.7 (15.7) | 299 |
| / | 1 | 236 (137) | 9.8 (8.6) | 507 |
| /tools/log-cost-calculator | 0 | 145 (75) | 21.1 (15.2) | 220 |
| /tools/log-levels | 0 | 96 (10) | 25.0 (24.6) | 106 |
| /features | 1 | 41 (30) | 6.6 (6.0) | 79 |
| /docs/getting-started/overview | 0 | 36 (6) | 13.5 (9.8) | 42 |
| /docs/ingestion/cloudflare-workers | 0 | 26 (6) | 30.5 (8.5) | 32 |
| /tools | 0 | 24 (5) | 19.7 (5.6) | 31 |
| /docs/ingestion/claude-code | 0 | 20 (21) | 30.6 (6.8) | 74 |
| /blog/bilis-traces-itself | 0 | 20 (2) | 3.2 (4.0) | 22 |
| /pricing | 1 | 15 (11) | 35.6 (8.0) | 36 |
| /features/mcp | 0 | 9 (3) | 54.7 (8.3) | 15 |
| /compare/datadog | 0 | 6 (0) | 25.2 (–) | 6 |
| https://www.bilis.app/ (duplicate host) | 0 | 0 | – | 8 |

### Striking distance (3 months, position 5–25, ≥ 5 impressions, brand queries removed)

| Query | Page | Impr. | Pos. | Vol/mo | KD |
|---|---|---|---|---|---|
| unix ts converter | /tools/timestamp-converter | 6 | 18.2 | 49,500 | 19 |
| timestamp to unix time | /tools/timestamp-converter | 14 | 19.2 | 14,800 | 24 |
| unix to timestamp | /tools/timestamp-converter | 6 | 17.3 | 14,800 | 38 |
| unix time to timestamp | /tools/timestamp-converter | 5 | 12.8 | 14,800 | 40 |
| time to unix timestamp | /tools/timestamp-converter | 15 | 16.9 | 8,100 | 32 |
| posix timestamp | /tools/timestamp-converter | 6 | 17.2 | 8,100 | 29 |
| datetime unix timestamp | /tools/timestamp-converter | 7 | 18.1 | 1,000 | 28 |
| unix timestamp milliseconds | /tools/timestamp-converter | 9 | 16.0 | 260 | 36 |
| convert time to unix timestamp | /tools/timestamp-converter | 11 | 12.1 | 70 | 27 |
| milliseconds to date converter | /tools/timestamp-converter | 8 | 13.6 | 50 | 11 |
| timestampms | /tools/timestamp-converter | 5 | 9.2 | 30 | 12 |
| date to seconds converter | /tools/timestamp-converter | 7 | 23.7 | 10 | 30 |
| timestamp to ist | /tools/timestamp-converter | 6 | 15.8 | 10 | – |
| convert time to unix time | /tools/timestamp-converter | 9 | 12.1 | not returned | |
| trace decoder | /tools/traceparent | 20 | 9.1 | not returned | |
| price per gb calculator | /tools/log-cost-calculator | 8 | 16.3 | 40 | 13 |
| threat detection platform cost estimate for 5tb logs | /tools/log-cost-calculator | 15 | 5.0 | not measured | |

Also seen in the last 28 days, outside that band: "traceparent generator" (/tools/traceparent, 23 impr., pos 3.8), "traceparent" (12, 31.3), "log levels" (/tools/log-levels, 14, 26.1), "log management pricing" (/tools/log-cost-calculator, 9, 37.1), "datetime to milliseconds" (7, 25.3), "date to unix milliseconds" (7, 37.3), "millis to time" (6, 33.5).

## 2. What the data says (strategy)

1. **The money page is wrong.** /compare/datadog says in four places that Bilis has no alerting. Alerting shipped on 2026-11-08. This is the only commercial page, and it undersells the product. Fix it before sending it traffic.
2. **The timestamp converter is still the traffic engine:** 45% of 3-month impressions, 0.6% CTR. PR #10 (open on the snapshot date) leads with date ↔ epoch in the title, H1 and FAQ. Don't retitle it again until the result is readable, 3–4 weeks after merge.
3. **Volumes moved between variants, so don't chase single phrasings.** "unix timestamp converter" went from 40,500 to 6,600 and "convert time to unix timestamp" from 18,100 to 70 since 2026-11-16, while "unix time converter" went from 4,400 to 49,500. Google Ads most likely regrouped the variants; that is an inference, not a measurement. The cluster still holds 49,500 ("epoch converter", "unix time converter", "unix ts converter", one shared number).
4. **Milliseconds are the easy end of the cluster.** "millis to date" 720 (KD 6), "milliseconds to date" 720 (KD 11), "datetime to milliseconds" 720 (KD 13), "ms to date" 320 (KD 8). Many of our converter queries in the last 28 days are about milliseconds, and the page barely uses the word.
5. **Log levels started moving.** /tools/log-levels went from 10 to 96 impressions, and "log levels" entered the tracker at 53. "log levels" is 1,900 at KD 0 and "syslog levels" 320 at KD 5.
6. **Commercial terms with weak KD:** "datadog alternative" 480 (KD 3), "datadog alternatives" 480 (KD 1), "datadog pricing calculator" 390 (KD 1), "sentry alternative" 210 (KD 2), "datadog vs new relic" 140 (KD 1), "new relic alternative" 110 (KD 0). "log management tool" is no longer easy: KD went from 1 to 24.
7. **The Claude Code docs page slipped** from position 6.8 to 30.6 on about the same impressions (20 vs 21, a small sample). Its title is still just "Claude Code — Bilis docs". "claude code monitoring" 390 (KD 12), "claude code telemetry" 170 (KD 15).
8. **Positioning constraint:** never "open source". Target "open source datadog alternative" (30/mo) only with honest "source-available" copy, or not at all.

## 3. Keyword targets (US, measured 2026-12-10)

Status: `match` = title/H1 already uses the phrasing; `page` = a page exists but doesn't; `none` = no page. Position = rank tracker 2026-12-05 (desktop; 2026-11-14 reading in brackets), `–` = not found in the results checked, blank = not tracked.

### Tier 1: page exists

| Keyword | Vol/mo | KD | Target page | Status | Pos. |
|---|---|---|---|---|---|
| epoch converter | 49,500 | 22 | /tools/timestamp-converter | page (PR #10) | |
| unix time converter | 49,500 | 32 | /tools/timestamp-converter | page | |
| unix ts converter | 49,500 | 19 | /tools/timestamp-converter | page | |
| timestamp to unix time | 14,800 | 24 | /tools/timestamp-converter | page | |
| unix time to timestamp | 14,800 | 40 | /tools/timestamp-converter | page | |
| unix to timestamp | 14,800 | 38 | /tools/timestamp-converter | page | |
| posix timestamp | 8,100 | 29 | /tools/timestamp-converter | page (PR #10) | |
| time to unix timestamp | 8,100 | 32 | /tools/timestamp-converter | page | |
| unix timestamp converter | 6,600 | 21 | /tools/timestamp-converter | match | – (–) |
| timestamp converter | 5,400 | 21 | /tools/timestamp-converter | match | |
| epoch to date | 1,900 | 16 | /tools/timestamp-converter | page (PR #10) | |
| date to unix timestamp | 1,900 | 35 | /tools/timestamp-converter | page (PR #10) | |
| current unix timestamp | 1,900 | 37 | /tools/timestamp-converter | page | |
| datetime unix timestamp | 1,000 | 28 | /tools/timestamp-converter | page | |
| millis to date | 720 | 6 | /tools/timestamp-converter | page | |
| milliseconds to date | 720 | 11 | /tools/timestamp-converter | page | |
| datetime to milliseconds | 720 | 13 | /tools/timestamp-converter | page | |
| millis to time | 590 | 27 | /tools/timestamp-converter | page | |
| timestamp to time | 590 | 34 | /tools/timestamp-converter | page | |
| datetime to unix timestamp | 480 | 19 | /tools/timestamp-converter | page | |
| ms to time | 480 | 20 | /tools/timestamp-converter | page | |
| ms to date | 320 | 8 | /tools/timestamp-converter | page | |
| date to milliseconds | 320 | 20 | /tools/timestamp-converter | page | |
| timestamp milliseconds | 260 | 20 | /tools/timestamp-converter | page | |
| unix timestamp milliseconds | 260 | 36 | /tools/timestamp-converter | page | |
| timestamp to pst | 110 | 31 | /tools/timestamp-converter | page | |
| unix timestamp nanoseconds | 10 | 27 | /tools/timestamp-converter | match | 17 (20) |
| nanosecond timestamp converter | 10 | – | /tools/timestamp-converter | match | 17 (25) |
| log levels | 1,900 | 0 | /tools/log-levels | match | 53 (–) |
| log level | 1,900 | 10 | /tools/log-levels | page | – (–) |
| logger level | 1,900 | 15 | /tools/log-levels | page | |
| logging levels | 1,900 | 25 | /tools/log-levels | page | |
| syslog levels | 320 | 5 | /tools/log-levels | page | |
| syslog severity levels | 260 | 6 | /tools/log-levels | page | – (–) |
| log level hierarchy | 210 | 20 | /tools/log-levels | page | |
| log severity levels | 40 | 0 | /tools/log-levels | page | – (–) |
| datadog pricing calculator | 390 | 1 | /tools/log-cost-calculator | page | – (–) |
| log volume calculator | 260 | 0 | /tools/log-cost-calculator | page | – (–) |
| log pricing | 210 | 18 | /tools/log-cost-calculator | page | |
| datadog cost calculator | 50 | 8 | /tools/log-cost-calculator | page | – (–) |
| price per gb calculator | 40 | 13 | /tools/log-cost-calculator | page | |
| w3c trace context | 170 | 26 | /tools/traceparent | page | – (–) |
| traceparent | 140 | 4 | /tools/traceparent | match | |
| traceparent header | 90 | 3 | /tools/traceparent | page | 40 (38) |
| w3c traceparent | 70 | 20 | /tools/traceparent | page | |
| traceparent decoder | not returned | | /tools/traceparent | match | 5 (78) |
| datadog alternative | 480 | 3 | /compare/datadog | page | – (–) |
| datadog alternatives | 480 | 1 | /compare/datadog | page | |
| claude code monitoring | 390 | 12 | /docs/ingestion/claude-code | page | |
| claude code telemetry | 170 | 15 | /docs/ingestion/claude-code | page | |
| claude code opentelemetry | 90 | 35 | /docs/ingestion/claude-code | page | |
| cloudflare workers logs | 90 | 29 | /docs/ingestion/cloudflare-workers | page | |
| mcp observability | 50 | 0 | /features/mcp | page | – (–) |
| laravel logging | 110 | 0 | /docs/ingestion/shippers | page | – (–) |

### Tier 2: no page yet (new indexable page, cite the row)

| Keyword | Vol/mo | KD | CPC | Suggested page | Notes |
|---|---|---|---|---|---|
| otlp | 1,900 | 16 | $24 | docs or blog explainer ("What is OTLP") | informational; link to /docs/ingestion/endpoints |
| distributed tracing | 480 | 27 | $17 | blog explainer | harder |
| log aggregation | 390 | 6 | $64 | blog explainer | informational |
| log management tool | 390 | 24 | $161 | features-style landing or blog | commercial; KD was 1 on 2026-11-16 |
| sentry alternative | 210 | 2 | $51 | /compare/sentry | Bilis has Issues + accepts Sentry-SDK envelopes; vendor names stay out of code identifiers |
| datadog vs new relic | 140 | 1 | $77 | blog | must stay neutral and checkable |
| opentelemetry logs | 140 | 18 | $17 | docs or blog | tracked, not found |
| new relic alternative | 110 | 0 | $41 | /compare/new-relic | |
| clickhouse observability | 90 | 4 | $18 | blog | |
| clickhouse logs | 70 | 9 | $17 | blog ("storing logs in ClickHouse") | we have the schema story already |
| signoz vs grafana | 70 | 0 | $10 | — | we are neither; skip unless honest framing exists |
| otel collector config | 50 | 15 | – | docs | |
| open source log management | 50 | 14 | $19 | — | "open source" phrasing: be careful |
| signoz alternative | 30 | 6 | $11 | /compare/signoz | |
| signoz vs datadog | 30 | 4 | $79 | — | |
| opentelemetry php | 30 | 0 | $6 | docs/blog | |
| opentelemetry backend | 30 | 9 | – | — | |
| open source datadog alternative | 30 | 0 | $31 | /compare/datadog | only with "source-available" copy |

### Requested but no volume returned, or not measured (don't cite a volume for these)

trace decoder, traceparent decoder, convert time to unix time, date to unix milliseconds, log management pricing, log management cost, claude code hooks logging, claude code production logs, mcp server for logs, otel severity number, self hosted observability, hyperdx alternative, bilis app.

### Measured dead ends (≤ 20/mo, or navigational to others)

self hosted datadog alternative 10, self hosted log management 10, self hosted sentry alternative 10, observability mcp server 10, openobserve alternative 10, grafana loki alternative 10, laravel opentelemetry 10, opentelemetry laravel 10, opentelemetry log levels 10, cloudflare workers opentelemetry 10, cursor mcp logs 10, mcp server logs 20, logging pricing 10 (was 260), log storage cost 10, log severity 10, traceparent generator 10, timestamp to ist 10, convert timestamp to seconds 10, date to seconds converter 10, otlp http 20, opentelemetry collector 1,000 at KD 76, opentelemetry traces 260 at KD 53, opentelemetry go 90 at KD 26. "bilis" is 1,900 but mostly not us: the word means "bile" in several languages.

## 4. Competitors

Not re-measured in this refresh; notes carried over from 2026-11-16.

| Domain | Notes |
|---|---|
| signoz.io | OTel-native, ClickHouse, open source; dominates "open source datadog alternative" SERPs |
| dash0.com | OTel-native SaaS; ranks with a /datadog-alternative landing page |
| uptrace.dev | OTel + ClickHouse; comparison content ranks |
| openobserve.ai | Self-hosted, AGPL; ranks with a docs comparison page |
| hyperdx.io | ClickHouse-based (ClickStack) |
| datadoghq.com | Price anchor: $0.10/GB ingest + $1.70/M indexed events (15 d, annual), checked 2026-10-09. Has an MCP server |
| epochconverter.com | Timestamp tools with both directions on one page (seen in a search on 2026-12-10). Most rivals in that search offer separate date → timestamp and timestamp → date inputs |

## 5. Site audit (2026-12-10, 63 pages, no JS rendering)

Healthy: no broken links, no missing titles or descriptions, canonicals present, sitemap (38 URLs) and robots.txt fine, auth pages `noindex`. Nothing from the 2026-11-16 audit has been fixed yet.

| Issue | Pages | Fix |
|---|---|---|
| Title > 60 chars | /tools/crawler-view (66), /blog/bilis-traces-itself (64), /blog/no-protobuf-library (62) | shorten, keyword first |
| Meta description > 160 | /tools (163), /tools/crawler-view (192) | trim |
| Missing H1 | /styleguide (noindex, low priority) | — |
| `www.bilis.app` and `http://` redirect with **302**, not 301 (checked 2026-12-10) | host-level | owner: fix in Traefik/Coolify (not in the repo) |
| /llms.txt returns 404 | — | `[needs decision]`: new public route |

The audit also flags /login and /register as needing JavaScript. They are `noindex`, so no action.

## 6. Work queue (prioritised; skip items covered by an open `loop/` PR)

1. **/compare/datadog: correct the alerting claims, then target "datadog alternative(s)".** `resources/views/marketing/compare/datadog.blade.php` lines 16, 25, 74 and 182 say alerting doesn't exist or is on the way. It shipped 2026-11-08: check what it does in `resources/docs/reference/alerting.md` and keep the real limits (no on-call, escalation or anomaly detection; no user-defined dashboards). In the same PR, put "Datadog alternative" in the title and add links to this page from /pricing and /features, whose only link today is the shared footer. Evidence: 480/mo at KD 1–3; page at 25.2 on 6 impressions.
2. **Log levels: depth for "log levels" and "syslog levels".** `resources/views/marketing/tools/log-levels.blade.php`: a table of syslog severities 0–7 with RFC 5424 names and codes, the order of levels from lowest to highest, when to use each, and an FAQ with matching `FAQPage` JSON-LD. The page already covers the OTel scale and choosing a level, so extend those sections. Evidence: 1,900/mo at KD 0–25, 320 at KD 5, 260 at KD 6, 210 at KD 20; impressions 10 → 96, tracker 53.
3. **Log cost calculator: target "datadog pricing calculator".** `resources/views/marketing/tools/log-cost.blade.php` title/H1/description and intro, honest that it estimates log costs only, from dated public list prices. Evidence: 390/mo at KD 1; impressions 75 → 145 with 0 clicks; not found for the head term.
4. **Claude Code docs page: title and intro for "claude code monitoring/telemetry".** `resources/docs/ingestion/claude-code.md` front matter title/description and the opening paragraph. Keep the slug. Evidence: 390/mo at KD 12, 170/mo at KD 15; 74 impressions in 3 months, 0 clicks, position 6.8 → 30.6.
5. **Timestamp converter: a milliseconds section.** Only after PR #10 is merged. `resources/views/marketing/tools/timestamp.blade.php`: add "Milliseconds to date, and date to milliseconds" with a worked example and code; leave the title alone. Evidence: 720/mo at KD 6, 11 and 13, 320 at KD 8.
6. **Audit fixes** (§5): crawler-view title/description, /tools description, the two long blog titles. Small; bundle into one PR.
7. **Traceparent: "traceparent header" / "w3c trace context".** `resources/views/marketing/tools/traceparent.blade.php`: extend the existing field section with `tracestate` and an FAQ. Evidence: 170 impressions, best page by clicks (8); "traceparent decoder" 78 → 5, "traceparent header" still at 40.
8. **New page: "What is OTLP"** (docs or blog), linking to the endpoints docs. Evidence: "otlp" 1,900/mo at KD 16.
9. **New compare page: /compare/sentry** (Issues + the envelope endpoint), only if it can be done honestly: name the trademark owner, state what Bilis lacks (verify each item), keep vendor names out of code identifiers. Evidence: "sentry alternative" 210/mo at KD 2.
10. **Internal linking, plus one docs fix:** every /tools page links to its docs page and to one money page (/compare/datadog or /features/mcp); docs ingestion pages link to the matching tool (timestamps → converter, severity → log levels, traces → traceparent). While in `resources/docs/ingestion/timestamps.md`, fix the example: `1756211400123456789` is 2025-08-26, not 2026.

## 7. Owner-only actions (remind in reports while open)

- Make `www.bilis.app` and `http://` redirect with **301** (Traefik/Coolify).
- Decide whether to publish the MCP post (`resources/blog/2026-10-10-production-logs-for-your-coding-agent.md`, `draft: true`).
- Directory listings for referring domains (awesome-selfhosted, OpenTelemetry registry, AlternativeTo) — from the 2026-10-10 plan.
- Run `/seo-refresh` every 2–3 weeks.

## Changelog

| Date | What changed |
|---|---|
| 2026-12-10 | Second snapshot: GSC to 2026-12-07, 111 keywords requested (99 returned a row), rank tracker 2026-12-05, fresh site audit. Queue re-ordered: compare-page alerting fix first, log levels up, converter work waits on PR #10. Competitors not re-measured |
| 2026-11-16 | First snapshot: GSC 3 months, 82 keywords measured, rank tracker 2026-11-14, fresh site audit, work queue v1 |
