---
paths:
  - 'app/Services/Uptime/**'
  - 'app/Models/Uptime*.php'
  - 'app/Enums/Uptime*.php'
  - 'app/Http/Controllers/Uptime*.php'
  - 'app/Http/Controllers/Api/Probe*.php'
  - app/Http/Middleware/AuthenticateProbeToken.php
  - 'app/Http/Requests/Uptime/**'
  - 'app/Console/Commands/Uptime*.php'
  - app/Services/Metrics/MetricQuery.php
  - config/uptime.php
  - 'resources/js/pages/uptime/**'
---

# Uptime

## Probe results: ProjectId comes from the check, never the payload
`POST /api/v1/probe/metrics` is the one named exception to "ProjectId only from the API key": `ProbeResultFanOut` looks up every check sharing the result's `uptime.target` and writes one row per check, stamping `ProjectId`, `uptime.check_id`, `probe.region`/`probe.name` (from the probe token) and `service.name = uptime`, overwriting whatever the payload said. Unknown target, or any metric but `httpcheck.duration`/`httpcheck.tls.cert_remaining` = rejected point (partialSuccess), never a 400. A database failure during the lookup is a 503 with `Retry-After`, like a ClickHouse one. Canary results (`canary-` key prefix) go to `ProbeStatus` (cache) and are never stored. The controller reuses `HandlesOtlpExport` via `authenticatedProjectId()`; do not copy request handling. Probe tokens (`uptime.probes`, sha256) are never project keys; `probe.token` must not be relaxed to accept one.

## Uptime verdicts: pure state machine, one read, events like issue events
`uptime:evaluate` reads `MetricQuery::uptimeRuns()` in batches of projects sized by check count, an oversized project split by check-id range (newest 3 runs per check×region, aggregated in ClickHouse). Runs are matched on `ProjectId` **and** `uptime.check_id`: any project key can send a metric with a forged check id, so never key a read by check id alone; all uptime SQL lives in `MetricQuery`. A `null` (overload, or a read that filled the row limit and may be cut) keeps that batch's states: never treat "no reading" as silence, and never judge from a possibly truncated read. `UptimeStateMachine` is pure: down = quorum of regions failed their last two runs; degraded = any latest failure short of that; a silent region abstains; too few voters = unknown, never down. Incidents open on entering down, dated from the earliest failed run (`failingSince`), and close only on up. Uptime is NOT an `AlertSource`: events (`uptime_down`/`uptime_recovered`/`uptime_tls_expiring`) are `insertOrIgnore`d on a dedupe key and notified after commit to channels flagged `uptime_events`; a muted check records but never sends. Uptime % is computed from incidents (`UptimeStats`), so it outlives the 30-day metrics TTL. Change semantics only with a case in `tests/Unit/Uptime/UptimeStateMachineTest.php`; SQL changes need `tests/Feature/Uptime/UptimeQueryLiveTest.php` run against a real server.

## uptime_checks.updated_at means "settings changed": verdict writes must not touch it
`ProbeTargets::version()` answers a probe's poll with a 304 from one aggregate (`count`, enabled count, `max(id)`, `max(updated_at)`), so probes do not load and decrypt every check each minute. That only works while `updated_at` moves on edits/pause/resume and nothing else: the evaluator saves with `$check->timestamps = false`, and any new background write to `uptime_checks` must do the same. Anything new that changes what a probe receives must either bump `updated_at` or be added to the version hash. For 5 s after the newest edit the version is untrusted (one-second resolution) and the document is tagged by content.

## target_key is an HMAC and canary counters are atomic
`UptimeCheck::targetKeyFor()` is `hash_hmac` keyed from `APP_KEY`, not a plain hash: the key is stored on every result row (`uptime.target`) and sent to probes, and it covers header values, so an unkeyed hash would let a weak secret be guessed offline. Rotating `APP_KEY` re-keys targets on next save (and already breaks the encrypted headers). `ProbeStatus::canary()` uses `add` + `increment` on separate passed/failed keys; never go back to get-then-put, since concurrent ingest workers record the same minute. Each run is counted once (a cache `add` on probe + canary + time), because a probe re-sends a batch that got a 503. `GET /health/uptime` exposes counts only: no region or probe names.
