# Uptime monitoring — Specification

Status: agreed 2026-09-25; revised 2026-11-16 after Alerting shipped (`specs/alerting.md`,
`specs/alerting-defaults.md`); **revised 2026-12-18: the probe is a purpose-built Go binary
(`probe/`), not `otelcol-contrib`** — see *Why a Go probe*. Steps 1–6 built.

## What changed on 2026-12-18

- **The probe is `bilis-probe`, a stdlib-only Go daemon in `probe/`** (Docker image, static
  binary, hardened systemd unit). It polls `GET /api/v1/probe/config` and **hot-reloads** its
  targets — no collector restart per config change — schedules each target at a stable offset
  inside its interval, bounds concurrency, refuses private addresses at dial time, and reports
  OTLP/JSON metrics to `POST /api/v1/probe/metrics`.
- **No URL fragment.** A result carries its target in an `uptime.target` attribute; nothing is
  stripped from `http.url` or `error.message`.
- **One point per run** (`httpcheck.duration`, with the verdict of the run in attributes) plus
  `httpcheck.tls.cert_remaining` on HTTPS, instead of the receiver's status/error/validation sums.
- `install.sh --probe` is dropped; `install.sh --check` (in-box agent checks) is unchanged.
- The number of checks is **not metered**: no `uptime_checks` plan count (the product goal is
  unlimited monitors); uptime rows stay out of the metric-points meter.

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
  - status page subscribers (the pages themselves shipped 2026-12-22, `specs/status-pages.md`)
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

We don't: on-call and escalation, phone/SMS, non-HTTP protocols, browser checks,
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

## Why a Go probe (2026-12-18; supersedes "Why the probe is the collector")

On 2026-11-16 the collector was kept. Revisited when the goal became **unlimited checks per
customer**, Better Stack-style. What the collector does badly at that scale:

- **Every config change is a restart.** With many customers adding and editing checks, a probe
  would restart about once a minute, dropping in-flight runs and resetting every receiver.
  The Go probe diffs targets by key and only starts or stops what changed.
- **Unbounded concurrency and burst.** `http_check` fires every target of a receiver at once;
  the spike needed six staggered receivers as a workaround. The Go probe gives each target a
  stable offset (`fnv1a64(key) % interval`) and a bounded worker pool.
- **Five points per run, four of them zero**, plus a filter processor to drop them. The Go
  probe writes one point per run carrying the run's own verdict, so the evaluator reads one
  metric and the fan-out needs no URL-fragment trick.
- **No SSRF guard.** Hosted probes fetch customer URLs; the Go probe refuses loopback,
  private, link-local (metadata), CGNAT and multicast addresses at dial time, after DNS.

What it costs: a second runtime to build, sign and release (the collector already had pinned
hashes and `InstallScriptTest`). It is standard library only, so its supply chain is the Go
toolchain; releases are still to be pinned by hash the way the collector's are.

## Architecture

```
 Bilis (app DB: uptime_checks, uptime_incidents)    probe × N regions (bilis-probe, probe/)
 ┌───────────────────────────────┐  GET config (ETag, 60s poll)   ┌────────────────────────────┐
 │ /api/v1/probe/config          │ ─────────────────────────────▶ │ hot-reloaded targets       │
 │ /api/v1/probe/metrics         │ ◀──── OTLP/JSON metrics ────── │ scheduler + worker pool    │
 │   └ HandlesOtlpExport +       │                                │ → batch (10 s) → gzip POST │
 │     OtlpMetricsMapper + fanout│                                └────────────────────────────┘
 │ uptime:evaluate (1/min)       │ → UptimeStateMachine → uptime_incidents
 │                               │ → alert_events (uptime_down / uptime_recovered / uptime_tls_expiring)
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

`target_key` is an **HMAC** (keyed from `APP_KEY`) of the normalised request definition: method,
URL, headers, body, validations, interval and follow-redirects. Keyed, because the key is stored on
every result row and sent to probes, and a plain hash over a header value would let a weak secret
be guessed offline. `updated_at` moves only when the check's settings do — verdict writes skip it —
because the probe config's version is read from it. Two identical checks in one project are refused, so a target maps to at
most one check per project.

### Probe config — `GET /api/v1/probe/config`

- Authenticated by a **probe token** (config `uptime.probes`, one per probe; sha256 stored), never a
  project key. The token names the probe's region and shard.
- Returns the probe's **unique targets** (`crc32(target_key) % shards == shard`) of **enabled** checks,
  plus the canaries. **The usual poll costs one aggregate query:** `ProbeTargets::version()`
  fingerprints `(count, enabled, max(id), max(updated_at))` with the probe's settings and the
  canaries into the `ETag`, and a matching `If-None-Match` is answered `304` without loading or
  decrypting a check. For 5 s after the newest edit the version is not trusted (`updated_at` has
  one-second resolution): the document is built and tagged by its content instead.
- Each target is `{key, url, method, headers, body, interval, timeout, follow_redirects, canary,
  validations}` (`ProbeTargets`). A result names its target in the `uptime.target` attribute.
- Canaries are targets with `canary: true` and a `canary-` key prefix.

### Probe ingest — `POST /api/v1/probe/metrics`

A fourth OTLP controller on `Api\Concerns\HandlesOtlpExport` + `OtlpMetricsMapper` (JSON, protobuf,
gzip, 503 + `Retry-After`, partialSuccess — all inherited). The one new step is **fan-out**:

- Each data point's `uptime.target` is looked up, and the row is written once per subscribing
  check (`ProbeResultFanOut`).
- The row is stamped with `uptime.check_id`, `probe.region`, `probe.name` and `service.name =
  uptime` — from the token and the lookup, never from the payload.
- A canary's result is recorded in the cache (`ProbeStatus`) and never stored as a row.
- Unknown target, or any metric but the two gauges below → rejected point, counted in `partialSuccess`, never a 400.

**Invariant exception (approved 2026-09-25):** on this endpoint `ProjectId` comes from Bilis's own
`uptime_checks` table via the target key — not from an API key. The request is authenticated by a
probe token, which can never be a project key. Nothing in the payload names a project. CLAUDE.md's
ProjectId invariant gains this one named exception when step 3 ships.

### Volume control

One `httpcheck.duration` gauge point per run — attributes `uptime.target`, `http.url`,
`http.method`, `http.status_code` (absent on a transport failure), `uptime.result` (`up`/`down`),
and on failure `uptime.cause`, `error.message`, `validation.type` — plus one
`httpcheck.tls.cert_remaining` point on HTTPS. A 1-minute check from 3 regions ≈ 4.3k rows/day
(8.6k over HTTPS).

`httpcheck.*` rows with `service.name = uptime` are excluded from the Free-plan metric-points meter, for in-box
checks too. Checks are not counted against any plan number.

### Config sync on the probe

The probe polls every `poll_interval` (60 s, ±10 % jitter):

- A conditional GET with the stored ETag; `304` changes nothing.
- On change: diff by key — start new targets, stop removed ones, keep the rest on schedule.
- Bilis unreachable, 5xx or 401: keep running the last good config.

Scaling out = raise the region's shard count (`uptime:probe-token … --shard --shards`) and add a
probe. Planning figure is still the spike's ≤ 5,000 targets per probe per minute on 1 vCPU.

**Self-hosted Bilis** runs its own probes, or none. `uptime.min_regions` (default 2) is the quorum.
With one region configured it is 1, and the UI labels every verdict "single region".

### Evaluator — `uptime:evaluate`

Scheduled every minute, `withoutOverlapping()`, `onOneServer`.

**The read.** `MetricQuery::uptimeRuns($projectIds, $from, $to)`, so the SQL stays in the query
service and inherits R14 and parameter binding. The fleet is read in **batches of projects**
packed by check count (`uptime.checks_per_read`; by default half the read's 200,000-row limit
divided by the regions), and a project larger than a batch is split into ranges of check ids, so the
number of checks is unbounded and no read can be cut short. A read
that fills the row limit is refused as unreadable — a cut answer would make checks look silent —
and a batch ClickHouse cannot answer keeps its own checks' state while the rest are judged. Each
read is:

- `2 × max interval + 150 s` of `service.name = uptime` rows that carry `uptime.check_id`;
- aggregated in ClickHouse to the newest three runs per `(check, region)`, so the rows returned
  grow with checks × regions, not with the window;
- grouped by `ProjectId` as well, and matched on it: `uptime.check_id` can be forged by sending a
  metric with one's own project key, `ProjectId` cannot, so no team can vote on another's check.

**The verdict.** A **pure** `UptimeStateMachine`, unit-tested without ClickHouse:

- A region's run **fails** on a transport error, a non-2xx/3xx status, or a failed validation — the
  probe writes the verdict as `uptime.result`.
- **Canary gate:** each probe also checks a few neutral URLs (`uptime.canaries`). A region's votes in
  a minute are discarded when most of its canary runs in that minute failed (`ProbeStatus`, cache,
  30 min). Each run is counted once, however often the probe re-sends its batch.
- **Silence:** a region whose latest run is older than one interval + 150 s abstains; it does not
  vote "down".
- **down** = at least `min_regions` voting regions fail on 2 consecutive runs. **degraded** =
  any voting region's latest run failed, short of down. **up** otherwise. Too few voting regions →
  `unknown`, which is never flipped to down. An incident stays open through degraded/unknown
  and closes only on `up`.
- A paused check is not evaluated, and its state becomes `unknown`; pausing closes an open incident.

**Detection time.** About 2–3 minutes for a 60 s check: two runs, plus the ingest flush, plus the
tick. It is not 30 seconds, and the docs say so.

**Watching the watcher.** Every tick writes `UptimeHeartbeat` (when, checks judged, checks
unread). `GET /health/uptime` (no auth, counts only) answers 503 `missing`/`stale` when the
evaluator has not ticked for three minutes and 503 `blind` when fewer regions are reporting than
the quorum — the two ways every check can sit on a stale "up". It also counts silent probes and
regions whose shards leave targets unchecked (`UptimeProbes::coverageProblems()`, also warned by
`uptime:evaluate`). The canary gate's counters are atomic cache increments, never read-modify-write.

### Incidents

- `uptime_incidents` columns: `check_id`, `started_at`, `ended_at`, `cause`, `regions` (JSON),
  `status_code`, `error_message`.
- `cause` is one of `transport`, `status`, `validation`.
- Opened on a transition to `down`, closed on the transition back to `up`. `started_at` is the
  **earliest failed run** in the unbroken streak of the regions that made the verdict
  (`UptimeVerdict::failingSince`, as far back as the three runs read),
  not the tick two runs later — never before the check was created or its last incident ended. A `degraded` spell is
  recorded on the check and shown on the page, but it is not an incident.
- **Uptime %** for any period = 1 − (incident time overlapping the period) / (the part of the
  period the check existed and was not paused). Only the current pause is known (`paused_at`): a pause
  that has ended counts as up. Computed from this table, so 90 days works
  although metrics are kept for 30.
- Response-time charts read the metrics, so they go back 30 days at most.

### Notifications (through alerting)

Uptime does not go through `AlertStateMachine` or `AlertSource`. Its own state machine already
decides `for` (two runs, quorum), and running a second state machine on top of it would
double-count. It rides the same tables as issue events instead:

- **New `AlertEventType` cases:**
  - `uptime_down`, dedupe key `uptime:{check}:{incident}:down`;
  - `uptime_recovered`, dedupe key `uptime:{check}:{incident}:recovered`;
  - `uptime_tls_expiring`, dedupe key `uptime:{check}:tls:{expiry date}:{threshold}`, at 14 and
    3 days — only the smallest threshold crossed. The date, not the unix time: the expiry is
    derived from the run time plus the remaining seconds and moves by a second between runs.
- Written with `insertOrIgnore` inside the evaluator's transaction. Only newly inserted events reach
  `AlertNotifier` after commit, so they are notified exactly once (alerting invariant).
- `alert_rule_id` is null. The event carries `uptime_check_id`.
- **Routing:** to the team's enabled channels with a new boolean `uptime_events`, mirroring
  `issue_events`. `alerts:provision` sets it on the "Team email" channel. For teams already
  provisioned, a one-off data migration does it (recognising the channel by its creation time, since
  its name can be edited), but only when the channel still exists, and it never re-creates one.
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

1. ✅ **Spike** — results below (for the collector; kept for the record).
2. ✅ `install.sh --check` / `--no-checks`. ⏳ Real-systemd-box run still owed.
3. ✅ **Probe plumbing** — `uptime_checks`, probe tokens (`uptime:probe-token`), both probe
   endpoints with fan-out, the Go probe (`probe/`), the meter exclusion.
4. ✅ **Evaluator and incidents** — `MetricQuery::uptimeRuns()` (live test), `UptimeStateMachine`,
   `uptime_incidents`, `uptime:evaluate` every minute.
5. ✅ **Notifications** — `AlertEventType` cases, `notification_channels.uptime_events` + data
   migration, provisioner flag, `AlertMessage`/webhook `data.uptime`, mute, docs.
6. ✅ **Uptime pages** — index, show, editor, badge, Agent checks, styleguide, docs page
   (`reference/uptime.md`).

Still owed: release pipeline for `bilis-probe` (pinned hashes), the hosted probe VPSes, and a
real multi-region soak.

## Decisions to confirm

1. **Where checks are created.** The 2026-09-25 spec put the editor on the project page. This
   revision moves it to the Uptime page, with a project select, because that is where people look
   for it. Confirm.
2. **Incidents only on `down`.** Degraded (one region failing) is shown but neither opens an
   incident nor notifies. Confirm, or notify degraded too after N minutes.
3. **TLS thresholds** fixed at 14 and 3 days, or configurable per check.
4. **Probe regions for the hosted service:** how many, and where (proposal: 3 — EU-West on the OVH
   box's provider, US-East, AP-Southeast — on small VPSes).

Built as proposed for 1–3: editor on the Uptime page with a project select; incidents and
notifications only on `down`; TLS thresholds fixed at 14 and 3 days.

## Spike results (2026-09-25, `otel/opentelemetry-collector-contrib:0.159.0` in Docker, debug exporter)

Historical: these measured the collector probe that the Go probe replaced. They still describe
what an in-box agent check (`install.sh --check`) emits.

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
