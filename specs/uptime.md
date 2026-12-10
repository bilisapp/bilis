# Uptime monitoring — Specification

Status: agreed 2026-09-25; **revised 2026-11-16** after Alerting shipped (`specs/alerting.md`,
`specs/alerting-defaults.md`). Steps 1–2 built; steps 3–6 to do.

## What changed in the revision

- **Notifications are in.** Alerting now exists, so a check going down or coming back is an
  **alert event** delivered through the team's existing channels (email, Slack, signed webhook), the
  way new and regressed issues already are. No new channel types, and no second notifier.
- **Uptime % beyond 30 days** is computed from incidents (app DB), not from metrics (30-day TTL).
- **Pause** and **mute until** per check; no scheduled maintenance windows.
- **Silent agents removed** from this spec: the `hosts.silent` alert template already covers it.
- **App DB, not SQLite:** tables are ordinary Laravel migrations, portable across PostgreSQL
  (production) and SQLite (tests).
- **Sidebar:** Uptime goes under **Triage** (the "Platform" group no longer exists).
- **Probe vs custom Go binary** reconsidered and the original decision kept (see *Why the probe is
  the collector*).
- **Better Stack parity** explicitly not the goal; what we match and what we don't is listed under
  scope.

## Purpose and scope

Cheap, scalable, **reliable** uptime monitoring built from what Bilis already has: the pinned
`otelcol-contrib` agent, the OTLP metrics pipeline, the `otel_metrics_*` tables and alerting's
channels.

- **In:**
  - HTTP(S) checks: method, headers, body assertions (contains / not contains / JSON path equals /
    regex / size), TLS expiry. Run every 60 or 300 s from Bilis-run probes in several regions.
  - An up / degraded / down state per check, decided by a quorum of regions, and **incidents**.
  - **Notifications** of down, recovered and TLS expiry through alerting's channels.
  - Uptime % for 24 h / 7 d / 30 d / 90 d, response time by region, and an incident timeline.
  - Pause a check, and mute its notifications until a time.
  - In-box checks through the customer's own `bilis-agent --check`, already built and shown
    alongside.
- **Out (deliberately):**
  - status pages (public pages, custom domains, subscribers)
  - on-call, escalation, acknowledgements, phone/SMS/push (CLAUDE.md: out of scope for alerting)
  - TCP / UDP / DNS / ICMP / SMTP checks, browser or transaction (Playwright) checks, screenshots
  - sub-minute intervals and per-check custom intervals beyond 60 / 300 s
  - scheduled maintenance windows (only "mute until", as alerting has)
- **Later, only if asked:**
  - heartbeat / cron monitors (an inbound ping URL)
  - an MCP `list-checks` tool; uptime events already reach `list-alerts`, because they are alert
    events
  - domain-expiry checks

### Against Better Stack Uptime

We match: checks from several regions confirmed before alerting, keyword/JSON assertions, TLS
expiry, incidents, uptime %, response-time charts, and email/Slack/webhook notifications.

We don't: status pages, on-call and escalation, phone/SMS, non-HTTP protocols, browser checks,
30-second checks.

What we have that they don't: an incident sits next to the logs, traces and issues of the same
project, in the same window.

## Design principles

1. **Dumb probes, smart centre.** Probes only make requests and report. The verdict is made once, in
   Bilis, by comparing regions.
2. **No new runtime.** A probe is `bilis-agent` in probe mode: the same pinned, SHA-256-verified
   `otelcol-contrib`, the same hardened systemd unit, the same installer.
3. **No new storage format.** Results are OTLP metrics from the `http_check` receiver, stored in the
   existing `otel_metrics_*` tables (30-day TTL) and read through `MetricQuery`.
4. **Pay per unique target, not per check.** Identical requests from different projects are probed once
   and fanned out on ingest.
5. **One notification path.** Uptime events are `alert_events` rows, deduplicated and delivered by
   `AlertNotifier` like every other event. Nothing about uptime knows how to send an email.

## Why the probe is the collector, not a custom Go binary

Considered again on 2026-11-16, because a purpose-built Go prober was proposed. Kept the collector:

- **The spike proves it is enough** for what is in scope: 5,000 targets per probe per minute on
  1 vCPU / 2 GB. Every assertion we offer is the `http_check` receiver's own validation vocabulary,
  and TLS expiry is built in.
- **A Go binary only buys what is out of scope**: TCP/DNS/ICMP, browser checks, heartbeats, retries
  inside the probe.
- **It would be a second runtime** to build, sign, pin, release and update on every probe. The
  collector already goes through the installer, its hash pins and `InstallScriptTest`.

Revisit only if non-HTTP checks move into scope, and look at contrib's other receivers before
writing one.

## Architecture

```
 Bilis (app DB: uptime_checks, uptime_incidents)    probe VPS × N regions (bilis-agent --probe)
 ┌───────────────────────────────┐  GET config (ETag, 60s timer)  ┌────────────────────────────┐
 │ /api/v1/probe/config          │ ─────────────────────────────▶ │ http_check (1m, 5m)        │
 │ /api/v1/probe/metrics         │ ◀───────── OTLP metrics ────── │ filter → resource(region)  │
 │   └ HandlesOtlpExport +       │                                │ → batch → otlp_http        │
 │     OtlpMetricsMapper + fanout│                                └────────────────────────────┘
 │ uptime:evaluate (1/min)       │ → UptimeStateMachine → uptime_incidents
 │                               │ → alert_events (uptime_down / uptime_recovered / uptime_tls)
 │                               │ → AlertNotifier → team channels with uptime_events = true
 └───────────────────────────────┘
```

### Checks (app DB)

`uptime_checks`:

| Column | Notes |
| --- | --- |
| `project_id` | Team-scoped route binding, like `{project}` / `{apiKey}` |
| `name`, `url`, `method` | |
| `headers` | Encrypted |
| `validations` | JSON in the receiver's own vocabulary: contains / not_contains / json_path+equals / regex / min_size / max_size |
| `interval` | 60 or 300 s |
| `enabled` | Pause |
| `muted_until` | Nullable |
| `target_key` | Unique per `(project_id, target_key)` |
| `state`, `state_changed_at` | `up` / `degraded` / `down` / `unknown` |
| `tls_expires_at` | Nullable; from the latest `httpcheck.tls.cert_remaining` |

`target_key` is a hash of the normalised request definition: method, URL, headers, body,
validations and interval. Two identical checks in one project are refused, so a target maps to at
most one check per project.

### Probe config — `GET /api/v1/probe/config`

- Authenticated by a **probe token** (config `uptime.probes`, one per probe; sha256 stored), never a
  project key. The token names the probe's region and shard.
- Returns the probe's **unique targets** (`crc32(target_key) % shards == shard`) of **enabled** checks,
  plus the canaries, as a ready-to-use collector config fragment. `ETag` = hash of the body; `304`
  when unchanged.
- Each endpoint is published as `url#bilis=<target_key>`. A fragment is never sent on the wire; it
  survives into the `http.url` attribute so a result maps back to its target exactly.
- Targets are spread over `http_check/0..5` receiver instances with staggered `initial_delay`, so a
  probe does not hit every target in the same instant (spike: concurrency is unbounded).

### Probe ingest — `POST /api/v1/probe/metrics`

A fourth OTLP controller on `Api\Concerns\HandlesOtlpExport` + `OtlpMetricsMapper` (JSON, protobuf,
gzip, 503 + `Retry-After`, partialSuccess — all inherited). The one new step is **fan-out**:

- Each data point's `target_key` (from the `http.url` fragment) is looked up, and the row is written
  once per subscribing check.
- The fragment is stripped from `http.url` and `error.message`.
- The row is stamped with `uptime.check_id` and `probe.region`.
- Unknown target → rejected point, counted in `partialSuccess`, never a 400.

**Invariant exception (approved 2026-09-25):** on this endpoint `ProjectId` comes from Bilis's own
`uptime_checks` table via the target key — not from an API key. The request is authenticated by a
probe token, which can never be a project key. Nothing in the payload names a project. CLAUDE.md's
ProjectId invariant gains this one named exception when step 3 ships.

### Volume control

`httpcheck.status` emits one point per status class (five per run, four always `0`). The probe's
`filter` processor drops the zeros, leaving ≈ 2 points per run (status + duration; `httpcheck.error`
only on failure). A 1-minute check from 3 regions ≈ 8.6k rows/day.

Rows with `service.name = uptime` are excluded from the Free-plan metric-points meter, for in-box
checks too. The plan unit for uptime is a soft **uptime checks** count in `config/plans.php` /
`PlanLimits`, shown and warned about like the others and never enforced.

### Config sync on the probe

`bilis-agent sync` runs on a systemd timer every 60 s:

- A conditional GET with the stored ETag.
- On change: `otelcol-contrib validate` the candidate, swap it in atomically, restart.
- Bilis unreachable or config invalid: keep running the last good config.
- Restarts reset cumulative sums; R15 reset handling covers it.

Scaling out = raise the region's shard count and add a VPS.

**Self-hosted Bilis** runs its own probes, or none. `uptime.min_regions` (default 2) is the quorum.
With one region configured it is 1, and the UI labels every verdict "single region".

### Evaluator — `uptime:evaluate`

Scheduled every minute, `withoutOverlapping()`, `onOneServer`.

**The read.** One read per tick, `MetricQuery::uptimeRuns($from, $to)`, so the SQL stays in the
query service and inherits R14 and parameter binding:

- the last 5 minutes of `service.name = uptime` rows that carry `uptime.check_id`;
- grouped by check, region and run timestamp.

**The verdict.** A **pure** `UptimeStateMachine`, unit-tested without ClickHouse:

- A region's run **fails** on a transport error, a non-2xx/3xx status, or a failed validation. A run
  **passes** iff a 2xx/3xx status point exists at that timestamp and no `validation.failed > 0`
  shares it (spike).
- **Canary gate:** each probe also checks Bilis itself and two neutral URLs. If a region's canaries
  failed in a minute, its votes for that minute are discarded.
- **Silence:** a region with no data for a check abstains; it does not vote "down".
- **down** = at least `min_regions` voting regions fail on 2 consecutive runs. **degraded** =
  exactly one region fails. **up** otherwise. Too few voting regions → `unknown`, which is never
  flipped to down.
- A paused check is not evaluated, and its state becomes `unknown`.

**Detection time.** About 2–3 minutes for a 60 s check: two runs, plus the ingest flush, plus the
tick. It is not 30 seconds, and the docs say so.

### Incidents

- `uptime_incidents` columns: `check_id`, `started_at`, `ended_at`, `cause`, `regions` (JSON),
  `status_code`, `error_message`.
- `cause` is one of `transport`, `status`, `validation`.
- Opened on a transition to `down`, closed on the transition back to `up`. A `degraded` spell is
  recorded on the check and shown on the page, but it is not an incident.
- **Uptime %** for any period = 1 − (incident time overlapping the period) / (the part of the
  period the check existed and was not paused). Computed from this table, so 90 days works
  although metrics are kept for 30.
- Response-time charts read the metrics, so they go back 30 days at most.

### Notifications (through alerting)

Uptime does not go through `AlertStateMachine` or `AlertSource`. Its own state machine already
decides `for` (two runs, quorum), and running a second state machine on top of it would
double-count. It rides the same tables as issue events instead:

- **New `AlertEventType` cases:**
  - `uptime_down`, dedupe key `uptime:{check}:{incident}:down`;
  - `uptime_recovered`, dedupe key `uptime:{check}:{incident}:recovered`;
  - `uptime_tls_expiring`, dedupe key `uptime:{check}:tls:{expiresAtUnix}:{threshold}`, at 14 and
    3 days.
- Written with `insertOrIgnore` inside the evaluator's transaction. Only newly inserted events reach
  `AlertNotifier` after commit, so they are notified exactly once (alerting invariant).
- `alert_rule_id` is null. The event carries `uptime_check_id`.
- **Routing:** to the team's enabled channels with a new boolean `uptime_events`, mirroring
  `issue_events`. `alerts:provision` sets it on the "Team email" channel. For teams already
  provisioned, a one-off data migration does it, but only when the channel still exists, and it
  never re-creates a channel.
- A check with `muted_until` in the future records events and sends nothing, as a muted rule does.
- `AlertMessage` titles: `[DOWN] {name}`, `[RECOVERED] {name} after {duration}`,
  `[TLS] {name} expires in {n} days`. Links go to the check page. The webhook carries `data.uptime`
  (`check`, `url`, `state`, `incident`, `regions`, `cause`, `status_code`, `error`).
- The Alerts page's history and the `alertBadge` show uptime events and down checks with no extra
  wiring. `list-alerts` (MCP) returns them as it returns issue events.

### In-box checks (customer agent) — built

`install.sh --check <url>` (repeatable) adds `http_check` to the customer's existing agent:

- Sends with the customer's own key through `POST /api/v1/metrics`, so ProjectId comes from the key
  as always.
- These rows carry no `uptime.check_id`, so the evaluator ignores them.
- The Uptime page lists them read-only, under "Agent checks", by `host.name` and `http.url`, with
  their last result and response time. They get no incidents and no notifications. A user who
  wants an alert writes a metric rule on `httpcheck.error`, as today.

### UI

**Uptime** under Triage in `AppSidebar.vue`, after Alerts. The badge counts down checks, in the
shared deferred `nav` group, via `App\Services\Uptime\UptimeBadge`.

- `uptime.index`:
  - the check list: state, name, URL, last response time, a 30-day bar of daily uptime, and TLS
    days remaining;
  - "Agent checks" below it;
  - "New check" opens an editor with a project select (decision below).
- `uptime.show`:
  - a fact strip: state, uptime 24 h / 7 d / 30 d / 90 d, TLS expiry;
  - response time by region (`ChartCanvas.vue`, series colours from `--chart-*`);
  - the incident timeline with cause and regions;
  - the latest run per region;
  - "Open logs for this window", which links to the project's logs over the incident.
- The editor lives on the check pages (create / edit / pause / mute / delete).
- Colours: state is data. Down uses `--severity-error`, degraded `--severity-warn`, up a neutral or
  chart token — never a new hue.
- New components go into the styleguide.

## Build order

1. ✅ **Spike** — results below.
2. ✅ `install.sh --check` / `--no-checks` (config validated by the 0.159.0 binary, shellcheck clean,
   mapper stores every shape with 0 rejected). ⏳ Real-systemd-box run still owed.
3. **Probe plumbing.**
   - `uptime_checks` with model and factory;
   - the probe token config;
   - `GET /api/v1/probe/config` and `POST /api/v1/probe/metrics` with fan-out;
   - probe mode in `install.sh` (`--probe`, `bilis-agent sync` timer, staggered receivers);
   - the meter exclusion for `service.name = uptime`.
   - **Tests:** fan-out writes one row per check and strips the fragment; an unknown target is
     rejected, never a 400; the probe token is never a project key. Then a live round trip.
4. **Evaluator and incidents.**
   - `MetricQuery::uptimeRuns()` (live SQL test);
   - pure `UptimeStateMachine` (canary gate, silence, quorum, single region, pause);
   - `uptime_incidents`;
   - `uptime:evaluate` in the scheduler.
5. **Notifications.**
   - `AlertEventType` cases;
   - the `notification_channels.uptime_events` migration and data migration;
   - provisioner flag;
   - `AlertMessage` and webhook payload;
   - mute;
   - docs in `resources/docs/reference/alerting.md`.
6. **Uptime pages.**
   - index, show and editor;
   - badge;
   - Agent checks;
   - styleguide entries;
   - `resources/docs` page;
   - the soft `uptime_checks` plan count.

After each step: CLAUDE.md architecture row, `.ai/rules/uptime.md` (record-rule), and
`specs/alerting.md` "Later" line updated.

## Decisions to confirm

1. **Where checks are created.** The 2026-09-25 spec put the editor on the project page. This
   revision moves it to the Uptime page, with a project select, because that is where people look
   for it. Confirm.
2. **Incidents only on `down`.** Degraded (one region failing) is shown but neither opens an
   incident nor notifies. Confirm, or notify degraded too after N minutes.
3. **TLS thresholds** fixed at 14 and 3 days, or configurable per check.
4. **Probe regions for the hosted service:** how many, and where (proposal: 3 — EU-West on the OVH
   box's provider, US-East, AP-Southeast — on small VPSes).

## Spike results (2026-09-25, `otel/opentelemetry-collector-contrib:0.159.0` in Docker, debug exporter)

- [x] **Name:** `http_check` — no deprecation warning in 0.159.0.
- [x] **Fragment:** `#bilis=<key>` survives verbatim into `http.url` **and inside `error.message`**
      (`Get "https://host/#bilis=ccc333": dial tcp: …`). Ingest strips it from both.
- [x] **Concurrency:** all targets of a receiver fire at once. 10 targets × 3 s delay → one 4 s scrape.
- [x] **Throughput** (1 vCPU, local nginx target, 0 errors): 3,000 targets → 2.7 s, 6,000 points;
      10,000 targets → 24 s, 20,000 points, ~600 MiB RSS. Planning figure: **≤ 5,000 targets per probe
      per minute on a 1 vCPU / 2 GB VPS**; shard beyond that.
- [x] **Burst:** concurrency is unbounded, so a probe hits every target in the same instant. Spread load by
      splitting a probe's targets over several receiver instances (`http_check/0..5`) with staggered
      `initial_delay` (0 s, 10 s, … 50 s) — to verify when probe mode is built.
- [x] **Filter:** `metric.name == "httpcheck.status" and value_int == 0` drops the four zero classes —
      4 targets → 12 points instead of 24.
- [x] **What a run emits:**
  - success: `httpcheck.duration` (Gauge, ms) + `httpcheck.status` (Sum, cumulative, not monotonic, value
    1, with `http.status_code`/`http.status_class`/`http.method`) + optional `httpcheck.tls.cert_remaining`
    (Gauge, s; `http.tls.san` is a **Slice** attribute).
  - HTTP error (503): same as success, with `status_class=5xx` — a status point is still emitted.
  - transport error (DNS, timeout, refused): **no status point**; `httpcheck.duration` +
    `httpcheck.error` (value 1, `error.message`).
  - failed validation: status 2xx as normal, plus `httpcheck.validation.failed` (value ≥ 1,
    `validation.type`). `validation.passed` needs enabling and is not needed.
  - Rule for the evaluator: a run **passes** iff a status point with class 2xx/3xx exists at that timestamp
    and no `validation.failed > 0` shares it.
