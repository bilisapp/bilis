# Bilis

Self-hostable log, trace **and metric** storage and search. **v1 is feature-complete and shipped**: OTLP/HTTP ingest (JSON + protobuf, plus a simple JSON fallback endpoint), OTel-compatible ClickHouse logs table, a log viewer UI (time range, project/service/severity filters, full-text search, live tail), and a built-in overview dashboard. **Traces shipped 2026-08-30**: `POST /api/v1/traces`, an `otel_traces` table with a `trace_summary` aggregate, a trace list (with a volume/error histogram, backed by the hour-keyed `trace_index`), a span waterfall (deep-linkable by `?span=`, searchable), per-service latency, links between a log line and its span in both directions, and Autofix reading the waterfall of the failing request. **Hosted plans shipped 2026-09-02**: a public `/pricing` page, a `/contact` form, and a **Free** tier whose limits (`config/plans.php`, read only through `App\Services\Plans\PlanLimits`) are **soft** — measured, shown and warned about, never enforced; a Team plan is "contact us". **MCP shipped 2026-09-02**: a remote MCP server at `POST /mcp` behind Passport OAuth (dynamic client registration, PKCE, always a consent screen), **read-only** tools over logs and traces (eleven since alerting) plus two prompts, so `claude mcp add --transport http bilis <url>/mcp` is the whole setup and no key is copied. **Metrics shipped 2026-09-25**: `POST /api/v1/metrics` (all five OTLP types, JSON + protobuf) into five exporter-shaped `otel_metrics_*` tables (30-day TTL, SCHEMA.md §2.5, R14–R16), a metric explorer page (one metric, filtered and grouped by attribute; counters as rates, histograms as percentiles), `list-metrics`/`query-metric` MCP tools and a soft Free-plan data-points meter — no rollups. **Issues shipped 2026-11-07**: exceptions (ERROR+ with a class or a stack) grouped by `ErrorFingerprinter` at ingest into `issue_summary`/`issue_hourly` (SCHEMA.md §2.6, R17–R18), a list and a Sentry-style issue page (stack with source context, causes, breadcrumbs, request/user/runtime context, tag breakdown, event stepping, Autofix), and resolve/ignore/reopen with derived "regressed" (notified through alerting's issue events). **Alerting shipped 2026-11-08**: threshold rules over logs, traces and metrics (count/rate/ratio, error ratio and span percentiles, a metric's own reading; window, optional group-by, `for`/`keep_firing_for`, no-data state — Prometheus/Grafana semantics), evaluated every minute by **querying** ClickHouse (never at ingest) into `alert_instances`/`alert_events`, notified by email, Slack incoming webhook or a Standard-Webhooks-signed webhook, an Alerts page with a rule editor and 24 h preview, a firing-count badge, `/health/alerting` for an external probe, new/regressed issue events, an MCP `list-alerts` tool and a soft Free-plan rule count — and **defaults**: every team, existing and new, is provisioned automatically with a "Team email" channel carrying issue alerts and up to six recommended rules for the data it sends (tune or turn off, never rebuilt; `specs/alerting-defaults.md`), plus a "Needs attention" dashboard card. No anomaly detection, escalation, on-call, acknowledgements or digests. **Uptime shipped 2026-12-18** (`specs/uptime.md`): HTTP(S) checks (assertions, TLS expiry, 60/300 s) run by **`bilis-probe`, a stdlib-only Go daemon in `probe/`** deployed in several regions, judged every minute by a quorum of regions into up/degraded/down/unknown and incidents, notified as alert events through channels flagged `uptime_events`; an Uptime page under Triage. No non-HTTP checks or sub-minute intervals. **Status pages shipped 2026-12-22** (`specs/status-pages.md`): a team publishes chosen checks under public names at `/status/{slug}`, with a response trace, hand-written outage updates and an Atom feed; and custom domains (verified by DNS, routed and certified by Traefik polling Bilis; off until configured). Still explicitly out of scope: log or trace cards on dashboards (dashboards hold metric charts only, shipped 2026-12-11), saved searches, eBPF, S3 tiering, replication, **self-serve billing/checkout**, and OTLP over **gRPC**. Push back on scope creep.

## Stack

- Laravel 13 (PHP 8.4) + Inertia v3 + Vue 3 + Tailwind v4 (shadcn-vue), Pest. App DB is **PostgreSQL** in production (everything except logs, traces and metrics); tests run on in-memory SQLite (`phpunit.xml`) and `.env.example`/`docker-compose.yml` still default to SQLite, so keep app-DB code portable across both.
- **ClickHouse** stores the logs, traces and metrics — accessed over its HTTP interface via `App\Services\ClickHouse\ClickHouseClient` (Laravel `Http` facade, **no ClickHouse composer package — keep it that way**). Config: `config/clickhouse.php` / `CLICKHOUSE_*` env vars.
- Deploy target: Traefik via Coolify on one OVH dedicated box, Octane/FrankenPHP.

## Architecture map

| Area                                                    | Where                                                                                                                                                                                                                                                                                                                                                                                                     |
|---------------------------------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| ClickHouse client + exceptions                          | `app/Services/ClickHouse/`                                                                                                                                                                                                                                                                                                                                                                                |
| ClickHouse DDL (idempotent, filename order)             | `database/clickhouse/*.sql`, applied by `php artisan clickhouse:migrate`                                                                                                                                                                                                                                                                                                                                  |
| Log ingest (OTLP JSON/protobuf + simple JSON)           | `routes/api.php`, `app/Http/Controllers/Api/`, mappers in `app/Services/Ingest/`                                                                                                                                                                                                                                                                                                                          |
| Envelope ingest (DSN clients; Sentry-SDK compatible)    | `app/Services/Ingest/Envelope/`, `Api\EnvelopeIngestController`, `App\Http\Middleware\AuthenticatePublicKey` (alias `project.public-key`). Browser access is a per-project origin allow list (`projects.allowed_origins`, `HandleEnvelopeCors`, alias `envelope.cors`); `config/cors.php` covers `api/v1/*` only. Vendor names live in the docs only — see `.ai/rules/envelope-ingest.md`                 |
| API-key auth (key -> project)                           | `App\Http\Middleware\AuthenticateProjectApiKey`, alias `project.api-key`; keys are `bilis_`-prefixed, only sha256 hash stored. Each key also carries a **public** half (`bilis_pk_`, stored in plaintext) that a DSN is built from (`App\Models\ProjectApiKey`)                                                                                                                                           |
| Monolog shipper (in-app)                                | `app/Logging/BilisLogger.php` (custom-driver factory) + `BilisHandler.php`; buffered batch POST to the simple ingest endpoint, flushed on `terminating()`/`close()`/full buffer. Channel `bilis` in `config/logging.php`, off unless `LOG_STACK` names it; inert without `BILIS_ENDPOINT`/`BILIS_API_KEY`. `trace_id`/`span_id` found in Monolog context or extra are promoted to top-level fields so they land in the `TraceId`/`SpanId` columns (a Monolog processor reading the OTel span is documented in `docs/ingestion/shippers.md`)                                                                                                 |
| Self-instrumentation (Bilis traces itself)              | `keepsuit/laravel-opentelemetry` + `config/opentelemetry.php`; the SDK is **opt-in** — no `OTEL_EXPORTER_OTLP_ENDPOINT`, no SDK. Metrics and OTLP logs exporters are `null` (Bilis does not ship its own metrics to itself — a choice, not a limitation; logs go through the `bilis` channel). `excluded_paths` must contain `api/v1/traces` or exporting to ourselves recurses. `App\Logging\AddTraceContext` taps the `bilis` channel to stamp trace/span ids. See `.ai/rules/self-instrumentation.md` |
| Hosted plans (soft limits, pricing, contact)             | `config/plans.php` + `app/Services/Plans/` (`PlanLimits` reads the eight published numbers — metric data points a day and alert rules per team included — retention from `legal.log_retention_days`, req/min from `security.ingest_rate_limit`; `PlanUsage` measures a team, R4 counts, cached 300s per UTC day). Props: `DashboardController`/`Teams\TeamController::edit` → `planUsage`, `ProjectController::index` → `planProjects`. UI: `PlanUsageCard.vue`, `resources/js/lib/plans.ts`, `types/plans.ts`. Public pages: `PricingController` → `resources/views/marketing/pricing.blade.php`, `ContactController` → `marketing/contact.blade.php` + `App\Models\ContactMessage` / `App\Mail\ContactMessageReceived`. See `.ai/rules/plans.md` |
| Log querying for the UI                                 | `app/Services/Logs/` (LogQuery, LogFilters, SeverityLevel)                                                                                                                                                                                                                                                                                                                                                |
| Remote MCP server (agents read logs, traces, metrics, alerts) | `routes/ai.php` (auto-loaded by the package — **not** in `bootstrap/app.php`, and it claims `/mcp`, so the public page is `/features/mcp`), `app/Mcp/` (`Servers/BilisServer`, eleven read-only `Tools/` (`list-metrics`/`query-metric` go through `MetricQuery`; `list-alerts` reads alert instances/events from the app DB), two `Prompts/`, `Concerns/ResolvesScope` — the team/project/window boundary), `App\Models\Passport\Client` (never skips consent), `AppServiceProvider::configurePassport()`, consent view `resources/views/mcp/authorize.blade.php`, docs `resources/docs/reference/mcp.md`, page `resources/views/marketing/mcp.blade.php`, in-app `ConnectAgentCard.vue` on the team settings page, and `ConnectAgentDialog.vue` (the same card, bare) opened from the dashboard's `ConnectAgentCallout.vue`, the Issues header and the rail's footer — all three only while the shared `agent.connected` prop (`User::hasConnectedAgent()`: a live Passport token within the refresh window) is false. `get-trace` reuses `Autofix\TraceContextBuilder`. See `.ai/rules/mcp.md` |
| Issues (grouped exceptions)                             | `IssueFingerprint` stamped by `App\Services\Ingest\LogWriter` with `App\Services\Issues\ErrorFingerprinter` (shared with Autofix); tables `issue_summary`/`issue_hourly` (`0015`–`0019`, SCHEMA.md §2.6, R17–R18). `app/Services/Issues/` (`IssueQuery` — all issue-table SQL; `IssueList` — nominate, merge status, filter, page; `IssueFilters`; `IssueState` — derived regressed); event/tag reads are `LogQuery::issueEvent/issueEvents/issueTags`. Status: `App\Models\Issue` + `IssueStatus`, row created on first decision. `IssuesController` (`issues.index/show/update`, uses `Concerns\BuildsAutofixState` shared with `LogsController`), `resources/js/pages/issues/{Index,Show}.vue` (Show is assembled from `IssueHeader`, `IssueEventNav`, `IssueException`, `IssueEventContext`, `IssueRecentEvents`), `IssuesToolbar`, `IssueListRow`, `IssueStatusBadge`, `IssueHistogram`, `StackTrace` (source excerpts via `CodeCanvas` `startLine`/`highlightLine`), `BreadcrumbList`, `IssueTagBars`; `lib/issues.ts` parses text stacks (PHP/V8/Java/Python/Ruby/Go). Live SQL proof: `tests/Feature/Issues/IssueQueryLiveTest.php`. See `.ai/rules/issues.md` |
| Alerting (rules, evaluation, notifications)            | Spec `specs/alerting.md`, `config/alerting.php`. Models `AlertRule`/`AlertInstance`/`AlertEvent` (append-only, `Prunable` 90 d, unique `dedupe_key`)/`NotificationChannel` (encrypted `config`, props only via `toSummary()`), enums `Alert*`/`NoDataState`/`NotificationChannelType`. **Extension point:** `App\Services\Alerting\Sources\AlertSource` (`evaluate`/`preview`/`rules`), registered in `config('alerting.sources')` — `LogAlertSource`/`TraceAlertSource`/`MetricAlertSource` over `LogQuery::alertValues()`/`TraceQuery::alertValues()`/`MetricQuery::series()`, shared plumbing in `Sources\Concerns\ReadsAlertValues`. **Evaluation:** scheduler (`routes/console.php`) → `alerts:evaluate` (`AlertsEvaluateCommand`, `EvaluationClock`, heartbeat `AlertingHeartbeat`) → queued `App\Jobs\EvaluateAlertRule` on the `alerts` queue (Horizon always consumes it, `config/horizon.php`) → pure `AlertStateMachine`. **Notifications:** `AlertNotifier` → queued Laravel `App\Notifications\AlertNotification` per channel (mail, `Channels\SlackWebhookChannel`, `Channels\WebhookChannel` signed by `Webhooks\StandardWebhookSigner`; middleware `FailWithoutRetry`/`ClearChannelFailure`); every outbound URL through `Webhooks\SafeWebhookUrl` → `ResolvedWebhookTarget`. Issue events: `alerts:evaluate` → `ScanIssueAlerts` (one per subscribed team, queue `alerts`, unique per team + minute, only for a team with an enabled `issue_events` channel) → `IssueAlertScan` → `IssueQuery::newIssueCandidates()` (R18 nominate current+previous hour, R17 headline) + `regressionCandidates()` (the team's resolved issues, key lookup on `issue_summary` by `LastIngested`; 180 s overlapping lookback; dedupe `issue:{p}:{fp}:new` / `:regressed:{resolvedAtUnix}`; ≤ 50 new per team per scan). Health: `GET /health/alerting` (`AlertingHealthController`), `alerts:heartbeat-check` in the scheduler healthcheck. UI: `AlertsController` (`alerts.index`/`alerts.history`/`create`/`edit`/`preview`/`mute`/`toggle`), `resources/js/pages/alerts/{Index,Edit}.vue`, `AlertRuleRow`/`AlertInstanceRow`/`AlertEventRow`/`AlertStateBadge`/`ThresholdChart`, `lib/alerts.ts`; channels on team settings via `Teams\NotificationChannelController` (`teams.notification-channels.*`) and `NotificationChannelsCard.vue`. **Defaults** (`specs/alerting-defaults.md`): catalogue `config/alerting_templates.php` (keyed `logs.error_spike` etc. — read via `AlertRule::template()`, never a dotted `config()` path); `alerts:provision` (every 15 min, `AlertsProvisionCommand`) + `CreateTeam` → `App\Jobs\ProvisionTeamAlerts` → `Alerting\Templates\AlertProvisioner` (reconciler: "Team email" channel once per `teams.alerting_provisioned_at`; never recreates a turned-off rule, upgrades only uncustomized ones on a `version` bump; `ProvisionResult`); rules carry `template_key`/`template_version`/`customized_at`; switch `alerting.provisioning`. Engine additions: `query.compare` (day/week baseline) and `query.min_events` on log/trace sources (`ReadsAlertValues::comparedWithBaseline()`), `project_ids = null` = every project now and later, no-data-firing series retired after `alerting.retire_after`. `Alerting\NeedsAttention` → deferred `needsAttention` on `DashboardController` → `NeedsAttentionCard.vue`. Docs `resources/docs/reference/alerting.md`. See `.ai/rules/alerting.md` |
| Uptime checks (probes, evaluator, incidents)           | Spec `specs/uptime.md`, `config/uptime.php` (probes from `BILIS_UPTIME_PROBES` = `name:region:shard:shards:sha256`, minted by `uptime:probe-token`; `min_regions`, canaries). **Probe** `probe/` (Go, stdlib only, its own `go test ./...`; Dockerfile, `deploy/bilis-probe.service`): polls `GET /api/v1/probe/config` (`Api\ProbeConfigController`, ETag/304, targets from `Uptime\ProbeTargets` — unique by `target_key`, sharded by `crc32 % shards`, plus canaries; the usual poll is a 304 from `ProbeTargets::version()`, one aggregate query) and posts OTLP/JSON to `POST /api/v1/probe/metrics` (`Api\ProbeMetricController` — the fourth `HandlesOtlpExport` controller, which overrides `authenticatedProjectId()`); both behind `probe.token` (`AuthenticateProbeToken`, never a project key). `Uptime\ProbeResultFanOut` writes each `httpcheck.duration`/`httpcheck.tls.cert_remaining` row once per check sharing the `uptime.target`, stamping `ProjectId`, `uptime.check_id`, `probe.region`, `service.name = uptime`; canary results go to `ProbeStatus` (cache), never rows. Models `UptimeCheck` (encrypted `headers`, `target_key` derived on save) / `UptimeIncident`, enums `UptimeState`/`UptimeCause`. **Evaluator** `uptime:evaluate` (every minute, inline) → `Uptime\UptimeEvaluator` → `MetricQuery::uptimeRuns()` in batches of projects sized by check count (a full or failed read keeps that batch's state) → pure `UptimeStateMachine` → check state, incidents, `alert_events` (`uptime_down`/`uptime_recovered`/`uptime_tls_expiring`, `alert_events.uptime_check_id`) → `AlertNotifier` to channels with `uptime_events` (muted checks record, never send). Uptime % from incidents (`UptimeStats`). Health: `UptimeHeartbeat` + `GET /health/uptime` (`UptimeHealthController`: stale/missing/blind → 503). UI `UptimeController` (`uptime.*`, `{uptimeCheck}` bound through project → team), `resources/js/pages/uptime/{Index,Show,Edit}.vue`, badge `UptimeBadge` (`uptimeBadge`, `nav` group). In-box agent checks (`install.sh --check`) are listed read-only via `MetricQuery::uptimeAgentChecks()`. SQL proven live in `tests/Feature/Uptime/UptimeQueryLiveTest.php`. Docs `reference/uptime.md`. See `.ai/rules/uptime.md` |
| Public status pages | Spec `specs/status-pages.md`. `StatusPage` (globally unique slug, `publicUrl()` builds every public link), pivot `status_page_uptime_check` (`public_name`, `position`), `StatusPageUpdate` (anchored to an incident). `App\Services\StatusPages\StatusPageReport` builds the whole page as arrays from the app DB plus `MetricQuery::uptimeTrace()`, cached 20–60 s; `PublicStatusPageController` (`status.show`, `status.feed`, no session or cookies), views `resources/views/status/` (the customer's page: no Bilis chrome). In-app `StatusPagesController`/`StatusPageUpdatesController` (`status-pages.*`), `resources/js/pages/status-pages/`. **Custom domains** (`config/status_pages.php`): `StatusPageDomain`, `App\Services\StatusPages\Domains\` (`DomainVerifier` — the stages; `DomainDns`, `DomainProbe`, `TraefikConfiguration`), `status-pages:check-domains` every minute, `GET /api/internal/traefik/status-domains` (bearer token), global middleware `ServeStatusPageDomain`, `StatusPageDomainController`, `StatusPageDomainCard.vue`. See `.ai/rules/status-pages.md` |
| Trace ingest (OTLP JSON + protobuf)                     | `POST /api/v1/traces` in `routes/api.php`, `Api\OtlpTraceController`, `App\Services\Ingest\{OtlpTraceMapper,MappedSpans,SpanWriter,SpanSemantics}`; `TraceIds` is the one trace/span id normaliser shared by the log, trace and envelope mappers (hex any case or protojson base64 → lowercase hex; traces reject unusable ids, logs keep the raw value). gRPC is not supported and is documented as such                                                                                                                                                                                                    |
| Trace querying for the UI                               | `app/Services/Traces/` (TraceQuery, TraceFilters, SpanTree). The list, its `tail()` poll and `histogram()` **nominate candidate ids from the hour-keyed `trace_index`** and then **re-aggregate every block on `trace_summary`** with the window in `HAVING` (R13); `summary()`/`linkedTraces()` are point lookups on `trace_summary`'s key; the waterfall reads `otel_traces` always inside a time window — `spansBetween()` bounded by the summary's own start/end (6 h cap) when a summary exists, `spans()` bracketed around a `ts` only when there is none; `services()` feeds the toolbar datalist; `LogQuery::countForTrace()` gives the trace page its "N logs" count                                                                                                                                                                                                                          |
| Metric ingest (OTLP JSON + protobuf)                    | `POST /api/v1/metrics`, `Api\OtlpMetricController`; the three OTLP controllers share `Api\Concerns\HandlesOtlpExport` (negotiation, 401/415/503, encoded partialSuccess — don't copy it into a fourth). `App\Services\Ingest\{OtlpMetricsMapper,MappedMetrics,MetricWriter,MetricTimestamp}`, decoder `Protobuf\OtlpMetricsProtobufDecoder` sharing the envelope messages via the `DecodesOtlpCommon` trait. Rows keyed by table; a point is rejected (never clamped) for a time outside 2000–2106, a non-finite value, buckets ≠ bounds + 1. See `.ai/rules/ingest.md` |
| Metric querying + explorer page                         | `app/Services/Metrics/` — `MetricQuery` (all metric SQL: catalog, attributes, `series()`), `MetricSeriesBuilder` + `HistogramMath` (pure: per-series cumulative deltas with reset detection, histogram merge, percentiles), `MetricFilters` (30-day cap). `MetricsController` (uses `Controllers\Concerns\ResolvesTeamProjects`), `resources/js/pages/metrics/Index.vue`, `MetricsToolbar.vue`, `MetricChart.vue`, `lib/metrics.ts`. **Two tabs** (`MetricsTabs.vue`): Hosts (`metrics.hosts`, `pages/metrics/Hosts.vue`, `HostsTable.vue`; rows from `MetricQuery::hosts()`, curated charts from `HostCharts` — fixed, not a dashboard; a bare `/metrics` redirects there when the team has hosts) and the explorer. Group-by/where read the point's attribute, then the resource's (`MetricQuery::attribute()`). Spec `specs/hosts.md`. Bucket widths for every chart come from `App\Services\Support\TimeBuckets`. SQL proven live in `tests/Feature/Metrics/MetricQueryLiveTest.php`. See `.ai/rules/metrics.md` |
| Metric dashboards (cards ↔ dashboards)                  | **Metric charts only.** `App\Models\{Dashboard,MetricCard}`, many-to-many through `dashboard_metric_card` (`position`, `width` belong to the pair). Every mapping write goes through `App\Services\Metrics\DashboardCards` (idempotent `add`/`remove`, `setDashboards`, `reorder`; 20 cards a dashboard). A card is the explorer's query without its window; a null `project_id` is every project. `MetricDashboardsController` (`metrics.dashboards.*`, pair route `PUT`/`DELETE metrics/dashboards/{dashboard}/cards/{metricCard}`; charts are nested deferred props `charts.card{id}` in groups of four) — not `DashboardController`, the built-in overview — and `MetricCardsController` (`metrics.cards.*`). UI: third Metrics tab, `pages/metrics/dashboards/{Index,Show}.vue`, `MetricCardDialog`, `DashboardCardPicker`, `DashboardCardTile`, `DashboardNameDialog`, `ConfirmDeleteDialog`; the explorer's "Add to dashboard", and `?card=` to edit one. Docs `reference/dashboards.md` |
| Linux server agent (one-line installer)                 | `GET /install.sh` → `InstallScriptController` serves `resources/install/install.sh` (POSIX sh, `__BILIS_ORIGIN__` from `config('app.url')`): installs pinned, SHA-256-verified `otelcol-contrib` 0.159.0 as the hardened systemd service `bilis-agent` (host metrics, journald logs, Docker stats when present) plus a `bilis-agent` CLI; key only in 0600 `/etc/bilis-agent/agent.env`. One-liner UI: `ServerInstallCommand.vue` (`lib/serverAgent.ts`) in `ApiKeyCreatedDialog` (real key) and `projects/Show.vue`. Docs `ingestion/server-agent.md`. See `.ai/rules/install.md` |
| Trace viewer pages                                      | `TracesController`, `resources/js/pages/traces/{Index,Latency,Show}.vue`. **Two tabs** — the list (`traces.index`, polling `traces.tail` every 5s) and service latency (`traces.latency`) — joined by `TracesTabs.vue` and sharing one toolbar and one query string (`traceFilterQuery()` in `resources/js/lib/traces.ts`). Waterfall: `SpanWaterfall.vue` (time axis, gridlines, legend, collapse) + `SpanWaterfallRow.vue`; detail: `SpanDetailPanel.vue` (tabbed attributes/events/links); header cells: `TraceFact.vue`; span search above the waterfall: `SpanSearch.vue` (`/`, dims non-matches, steps with Enter/arrows); `?span=` preselects and reveals a row and stays in sync on selection — build links with `traceHref()` in `lib/traces.ts`, never by concatenating `?ts=`; list: `TraceListRow.vue` (copy button), `TracesToolbar.vue`, `TraceHistogram.vue` (deferred prop, click-to-zoom), `ServiceLatencySection.vue`; keyboard: `useListCursor` (j/k, shared with the log list via `useLogKeyboard`) |
| Log → trace preview panel                             | `TracePanel.vue` beside the stream in `resources/js/pages/logs/Index.vue`, fed by `traces.panel` (`TracesController::panel`) over XHR. An in-flow column, never an overlay: the stream narrows and stays clickable so the panel swaps from row to row. `LogRowActions.vue` **emits**; the page owns the state and drops stale responses. Reuses `SpanWaterfall.vue` in `compact` mode |
| Autofix trace context                                   | `App\Services\Autofix\{TraceContextBuilder,TraceWaterfallRenderer}`: when the triggering log row carries a `TraceId`, the task gets a text waterfall (≤ 60 spans / 3,000 chars — trigger span, its ancestors, every error, then the slowest) fetched at raise time, frozen into `error_context['trace']`, rendered in the prompt and on the job page. Never a reason to refuse a job. See `.ai/rules/autofix.md` |
| JavaScript unit tests (vitest)                          | `pnpm test`, `vitest.config.mjs`, `resources/js/lib/__tests__/` — `lib/traces.ts` parsing/geometry/query builders are covered here; add a case when you touch them |
| One-off ClickHouse maintenance                          | `clickhouse:materialize-index` (`ClickHouseMaterializeIndexCommand`) — deliberately not part of `clickhouse:migrate`, which runs on every container boot                                                                                                                                                                                                                                                 |
| Log viewer page                                         | `LogsController`, `resources/js/pages/logs/`, `LogsToolbar.vue`, `LogEntryRow.vue`, `resources/js/lib/logs.ts`. **Query language** (`service:api level:>=warn @http.route:/pay* -"read only"`, one `?query=`): parsed by `LogSearchParser` → `LogSearchTerm` → `LogSearchSql` (appended in `LogQuery::conditions()`), and by its browser twin `resources/js/lib/logQuery.ts` (colouring, completion, chips editing the text); both run `tests/Fixtures/log-search/cases.json`. UI `LogQueryBar.vue`, `LogQuerySyntaxDialog.vue`; completion from `logs.attributes` via `useLogAttributes`. SQL proven live in `tests/Feature/Logs/LogSearchLiveTest.php` |
| Projects (team-scoped, slug route key)                  | `App\Models\Project`, belongs to existing Teams system                                                                                                                                                                                                                                                                                                                                                    |
| Projects & API keys UI                                  | `ProjectController`, `ProjectApiKeyController`, `resources/js/pages/projects/`, project/API-key modals in `resources/js/components/`; `{project}` / `{apiKey}` route bindings are team-scoped in `AppServiceProvider`                                                                                                                                                                                     |
| Contextual onboarding (no projects -> no logs -> ready) | `App\Services\Logs\LogOnboarding` + `LogQuery::hasAnyLogs()`; `onboarding` prop from `LogsController` and `DashboardController`; `GetStartedPanel.vue` renders both steps on the logs page and the dashboard (until `ready`)                                                                                                                                                                              . Traces do **not** join this ladder: `TraceQuery::hasAnyTraces()` drives a local empty state on the traces page, so "never sent a span" reads differently from "nothing in this window" |
| Left navigation + page chrome                           | `AppSidebar.vue` (Dashboard; Explore: Logs, Traces, Metrics; Triage: Issues — with the shared, deferred `issueBadge` count from `App\Services\Issues\IssueBadge` —, Alerts — with `alertBadge` (firing series, `App\Services\Alerting\AlertBadge`, same `nav` deferred group, 60 s) — and Autofix; Setup: Projects, Docs ↗), groups rendered by `NavMain.vue` (`label`, `badge`, `external`); team + account in one `NavAccount.vue`. Every page opens with `PageHeader.vue` (breadcrumbs become its eyebrow via `usePageTrail`); sections are `PageSection`/`SectionHeader`, fact strips `FactStrip` + `TraceFact`, attribute rows `KeyValueList`, empty states `SurfaceMessage`, timed-out reads `StorageBusy`; toolbars use `FilterSelect`/`SegmentedControl`, lists `KeyHint` footers, trends `BarSparkline`. See `.ai/rules/pages.md` and DESIGN.md "Layout"                                                                                                                                                                                                               |
| Public chrome, shared by every logged-out surface       | `resources/views/components/public/{head,header,menu-panel,footer}.blade.php` (menus are native popovers, no script; their links come from `App\Services\Localization\PublicMenu`, shared with the footer and homepage), social card `resources/views/components/social-meta.blade.php`, inline animated mark `resources/views/components/marketing/logo-{mark,icon}.blade.php`; pinned by `tests/Feature/PublicChromeTest.php`                                                                                                                                |
| Styleguide / component showcase (public)                | `/styleguide` route, `resources/js/pages/styleguide/`, Inertia root view `resources/views/styleguide.blade.php`                                                                                                                                                                                                                                                                                           |
| Marketing pages (public, Blade only)                    | `resources/views/marketing/` (`home`, `features` — an index — with one page per feature in `marketing/features/` on `<x-marketing.feature-page>`, legal), partials in `resources/views/marketing/partials/` (the homepage is one example outage plus a dated Better Stack comparison; its drawings are `public/plates/`, printed on the `paper` utility), shared Blade pieces in `resources/views/components/ui/` (eyebrow, section-header, button, badge, figure, panel — same tokens as the app; `.ai/rules/views-marketing.md`), layout `resources/views/components/layouts/marketing.blade.php`; routes `home` / `features` / `features.{feature}`                                                                                                                                                                                                  |
| Landing-page JavaScript (one Blade-only bundle)         | `resources/js/marketing/marketing.ts` → `hero-shader` (Paper `ShaderMount`, `resources/js/marketing/fold-gradient-shader.ts`), `live-tail`, `copy`. See `.ai/rules/marketing.md`                                                                                                                                                                                                                          |
| Blog (Blade + CommonMark)                               | `resources/blog/{yyyy-mm-dd}-{slug}.md` (front matter: title/description/date/author, `draft: true` to withhold), `App\Services\Blog\`, `BlogController`, `resources/views/blog/`, layout `resources/views/components/layouts/blog.blade.php` (carries the Atom autodiscovery link); routes `blog.index` / `blog.show` / `blog.feed`                                                                      |
| Markdown shared by docs and blog                        | `App\Services\Markdown\` (FrontMatter / MarkdownRenderer / RenderedMarkdown). Docs-only behaviour — the section tree, nav order, `/docs/*.md` raw output — stays in `App\Services\Docs\`                                                                                                                                                                                                                  |
| Public docs (Blade + CommonMark)                        | `resources/docs/{section}/{page}.md` (front matter: title/description/order, `_section.md` per group), `App\Services\Docs\` (DocsRepository/DocsPage/DocsSection), `DocsController`, `resources/views/docs/`, layout `resources/views/components/layouts/docs.blade.php`, nav `resources/views/components/docs/nav.blade.php`, prose styles `.docs-prose` in `app.css`; routes `docs.index` / `docs.show` |
| Charts (Apache ECharts)                                 | `ChartCanvas.vue` wrapper; register chart types in `resources/js/lib/echarts.ts`; theme comes from CSS tokens via `useChartTokens` — never hardcode chart colours                                                                                                                                                                                                                                         |

## Invariants (do not break)

- **Ingest never returns 400.** Malformed records are skipped best-effort with counts (`partialSuccess` for OTLP). ClickHouse failure -> 503 + `Retry-After`. The client is never blamed.
- **ProjectId comes only from the authenticated API key** (ingest) or the current team's projects (UI). Never from the payload or from a slug reaching SQL. **One named exception:** `POST /api/v1/probe/metrics` (uptime probes) takes it from Bilis's own `uptime_checks` row via the result's target key (`ProbeResultFanOut`); the request is authenticated by a probe token, which is never a project key, and nothing in the payload names a project. It is a `String` column, so ids are cast at the controller boundary. The sort key leading with it is *clustering, not isolation* — never call it a tenancy boundary.
- **`database/clickhouse/SCHEMA.md` is the source of truth** for the `otel_logs`, `otel_traces`, `trace_summary`, `trace_index` and five `otel_metrics_*` tables: pinned collector tag, exact DDL, rules R1–R16. Column names and types belong to the OTel exporter (R1); `ORDER BY`, `PARTITION BY`, `TTL`, indexes and `ProjectId` are ours. Read it before touching the DDL or any query against the table.
- **Every log query follows R4.** Sort key `(ProjectId, Timestamp, ServiceName)`: a plain `ProjectId IN … AND Timestamp >= {from} AND Timestamp <= {to}`, `ORDER BY Timestamp DESC`, no bucket expression. The base predicate is built in one method (`LogQuery::conditions()`); user filters append to it and never replace the ProjectId predicate.
- **Body search must match the index expression exactly** (R5, ClickHouse >= 26.2): `hasAnyTokens(lower(Body), [lower({q:String})])` against `INDEX idx_lower_body lower(Body) TYPE text(tokenizer = 'splitByNonAlpha')`. The `lower()` wrapper stays on **both** sides — the tokenizer splits but does not fold case, and dropping it loses case-insensitivity and the index at once, silently. The non-token fallback is `lower(Body) LIKE lower(...)`, not `Body ILIKE`, for the same reason. Prove index use with `SETTINGS force_data_skipping_indices = 'idx_lower_body'`.
- **Traces:** `StatusCode`/`SpanKind` store the exporter's `String()` literals (`Error`, `Server`), never the proto enum names — `trace_summary_mv` counts errors with `countIf(StatusCode = 'Error')` (R10). `trace_summary` is an `AggregatingMergeTree`, so **every read re-aggregates** with `GROUP BY ProjectId, TraceId`; without it a trace whose spans arrived in several insert blocks is returned several times with partial counts (R11) — and **the time window belongs in `HAVING min(Start)`, never in `WHERE`**, or a window boundary between two blocks aggregates a fragment (reproduced: empty root, half the spans). Time-range reads nominate from `trace_index` first (R13). `Events.*`/`Links.*` are position-aligned parallel arrays (R12); `Events.Timestamp` is `DateTime64(9, 'UTC')` like `Timestamp`.
- **Ingest validates what ClickHouse would silently discard after the ack** (`wait_for_async_insert=0`): every Map column and `Array(Map)` element is cast to `(object)` unconditionally (a `"0"` key would otherwise encode as a JSON list and lose the batch); `*UnixNano` values outside 2000–2261 are rejected, never saturated; spans with an unusable trace/span id are counted as rejected, not stored invisibly. `tests/Feature/Ingest/LiveIngestRoundTripTest.php` inserts and reads back against a real server.
- **All ClickHouse SQL is parameterized** with `{name:Type}` server-side placeholders — never string-interpolate values.
- Inserts use `async_insert=1` / `wait_for_async_insert=1` (`clickhouse.durable_inserts`, default on) — success means *written*, and a failed flush throws, so ingest answers a retryable 503 instead of acking and losing the batch. Still one node: written is not replicated or backed up.
- **OTLP protobuf is decoded in-process, in pure PHP** (`app/Services/Ingest/Protobuf/`) — no composer package, no `ext-protobuf`, and it stays that way. It emits the same array shape the JSON path produces, so `OtlpLogMapper` never learns which encoding arrived; the equivalence is asserted against fixtures captured from a real Go exporter (`tests/Fixtures/otlp/`). `BILIS_OTLP_PROTOBUF=false` restores the old 415. OTLP over **gRPC** is still out of scope.
- **Bilis is deployed and the tables hold real data.** **Applied schema files are append-only:** never edit a `database/clickhouse/*.sql` file that has shipped — a schema change is always a new, numbered, doubly-guarded file (`ADD COLUMN IF NOT EXISTS`, `ADD INDEX IF NOT EXISTS`, …), because `CREATE TABLE IF NOT EXISTS` cannot alter an existing table and `docker-entrypoint.sh` runs `clickhouse:migrate` once per container role. Fresh installs get the change the same way deployed ones do. `0015_alter_otel_logs_issue_fingerprint.sql` is the worked example; SCHEMA.md still documents the effective table and names the file that added each change. There is still no backup.
- **Alerting never runs on the ingest path** — rules are evaluated by querying ClickHouse on a schedule; no writer, mapper or ingest controller knows a rule exists.
- **An `AlertSource` that cannot read throws `AlertSourceUnavailable`; it never returns `[]`.** Empty means "no data", which can fire or resolve; an error keeps every instance's state and marks the rule's health `err`.
- **Alert events are notified once:** unique `dedupe_key`, `insertOrIgnore`, and only newly inserted events reach `AlertNotifier`, after commit. Queued notifications carry ids, never a webhook URL or secret, and every customer-supplied URL is fetched through `SafeWebhookUrl`'s pinned request.
- Ingest bodies sent with `Content-Encoding: gzip`/`deflate` are inflated (`App\Services\Ingest\RequestBody`, capped); anything else -> 415 naming what is supported.

## Frontend conventions

- **Public marketing pages are Blade, never Inertia.** Anything a logged-out visitor is meant to read (the `/` landing page and whatever follows it) lives in `resources/views/marketing/` under `<x-layouts.marketing>` and loads `@vite('resources/css/app.css')` only — no Inertia bundle. Inertia is for in-app, authenticated surfaces. Inertia SSR is off (`config/inertia.php`, `inertia({ ssr: false })`) and stays off: the pages that needed pre-rendering are Blade now.

  **`/styleguide` is the one sanctioned exception**, and it is not a licence for a second one. It is a live gallery of
  the app's own Vue components, so rendering it as Blade would defeat its purpose; it is public, boots the app bundle,
  and paints after JavaScript. It still wears the shared Blade chrome — its Inertia root view (
  `resources/views/styleguide.blade.php`) wraps `@inertia` in `<x-public.header>` / `<x-public.footer>` — so the header
  and footer are server-rendered there like everywhere else. Any *other* public page goes in Blade.

- **One header, one footer, one `<head>`, for every public surface.** The landing page, features, blog, docs and
  styleguide are built three different ways, and a visitor must not be able to tell: they all render
  `<x-public.header>` / `<x-public.footer>` / `<x-public.head>`. Add a nav item in `header.blade.php` and every surface
  gets it. The pre-paint `background-color` and the `theme-color` metas in `head.blade.php` must stay equal to
  `--background` in both modes.

- **Every new reusable Vue component must be added to the `/styleguide` showcase** (`resources/js/pages/styleguide/`) in the same change — add it to the matching section (or a new one) with realistic Bilis-flavored demo content. A component that isn't in the styleguide isn't done.
- **Charting: use Apache ECharts** (`echarts`) for all charts — not chart.js, not hand-rolled SVG. It is installed and wired: import tree-shakeably from `echarts/core`, register new chart types in `resources/js/lib/echarts.ts`, always render through `ChartCanvas.vue`, and take colours from `useChartTokens` — never a literal. Showcase every new chart in the styleguide's Charts section.

## Git

- **Do not commit.** The user commits when they're ready — leave the working tree for them to review and stage. Only commit if they explicitly ask for one in the moment.

## Branding

**Colour belongs to data; the chrome is achromatic.** The whole interface — surfaces, borders, buttons, focus rings, nav, icons, type — is built from one neutral ladder (hue 225 at 8–20% saturation, per-mode) defined in `resources/css/app.css`. There is no accent colour, no brand hue in the UI, and no coloured primary button. Only three families carry hue, and all three are data:

- **Severity** — `--severity-{trace,debug,info,warn,error,fatal}` and the `text-severity-*` / `bg-severity-*` utilities.
- **Chart series** — `--chart-1..5`. This is also what colours a **span waterfall bar**, keyed by service: a service is a data series, so the waterfall spends this palette rather than inventing a family of its own (`serviceColours()` in `resources/js/lib/traces.ts`, five slots cycled, legend above the chart). A failed span overrides to `--severity-error`, because "this broke" outranks "this belongs to payments".

- **Magnitude** — `--magnitude-1..4` and the `text-magnitude-*` / `bg-magnitude-*` utilities: *how big a number is*, not what it means. The only non-categorical family: one hue walking from the interface's own neutral cast (225) toward violet, so four steps read as one scale. Applied through `durationClass()` / `magnitudeLevel()` in `resources/js/lib/traces.ts`, on absolute thresholds (50 ms / 500 ms / 5 s) so a duration looks the same on every surface. Never on a waterfall bar — the bar's *length* already encodes duration, and two encodings of one quantity on one row fight.

Severity and chart series are drawn from the Bilis mark's tail (`--color-mark-{gold,teal,crimson,navy}`), which is the palette's origin and is never used for chrome. `destructive` is the single stated exception, because it warns about an action rather than describing data.

Dark is the designed-for mode; light is authored separately, never derived. Font: **Geist** for the interface, **Geist Mono** for log data — self-hosted via the Vite font plugin. IBM Plex Mono is available as a per-account alternate (Settings -> Appearance). Wordmark: "Bilis" with the mark (`AppLogo.vue` / `AppLogoIcon.vue`), which keeps its tail colours. Living reference: the `/styleguide` page. Full system: `DESIGN.md`.

## Commands

```bash
composer run dev              # app + vite + queue + pail
php artisan test --compact    # Pest (use --filter/paths for speed)
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse    # larastan level per phpstan.neon — keep it clean
php artisan clickhouse:migrate
php artisan clickhouse:materialize-index   # one-off, operator-run; never on boot
pnpm run build                # must pass (vue-tsc + vite)
pnpm test                     # vitest — resources/js/lib/__tests__
composer hooks:install       # enable .githooks/pre-commit (autofixes lint/format and re-stages, then gates on types; no tests; `composer setup` does this too)
php artisan wayfinder:generate --with-form   # ALWAYS --with-form; without it .form() is stripped from every generated route and ~19 files break
```

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.4. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `pnpm run build`, `pnpm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record durable rules with `record-rule` so the next agent or teammate inherits them instead of working them out again. Pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Always use `record-rule`, never your native memory or notes tool — native memory is personal and session-scoped; only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `pnpm run build` or ask the user to run `pnpm run dev` or `composer run dev`.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
