---
paths:
  - 'app/Services/ClickHouse/**'
---

# Click House

## ClickHouse access goes through ClickHouseClient over HTTP
There is no ClickHouse PHP driver in this project by design — everything goes over the HTTP interface via the `Http` facade in `App\Services\ClickHouse\ClickHouseClient`.

Never interpolate user values into SQL. Use ClickHouse server-side query parameters: `{name:Type}` in the statement and pass values through the `$params` array of `select()`, which sends them as `param_<name>` query parameters.

Inserts always use `FORMAT JSONEachRow` with `async_insert=1` and, by default, `wait_for_async_insert=1` bounded by `wait_for_async_insert_timeout` = `clickhouse.timeout` — so a successful `insert()` means the part is written, and a refused row or failed flush throws (→ 503) instead of being acked and dropped. `clickhouse.durable_inserts=false` (`CLICKHOUSE_DURABLE_INSERTS`) restores fire-and-forget for operators who want it. Measured locally: ~70 ms per insert durable vs ~1 ms. Proven live in `LiveIngestRoundTripTest` (both durability tests fail with the setting off). Retried identical batches are deduplicated on 26.9 (`non_replicated_deduplication_window`).

Failures throw `ClickHouseException`. Call `isOverload()` to decide whether to map to a 503 (connection failure, 429/502/503/504, or ClickHouse codes 159/202/203/209/210/241/252); a statement error such as code 62 returns false.

Schema lives in `database/clickhouse/*.sql` — one idempotent statement per file, applied in filename order by `php artisan clickhouse:migrate`.

## The logs schema and its rules live in database/clickhouse/SCHEMA.md
`database/clickhouse/SCHEMA.md` is the source of truth for the `otel_logs` table: the pinned collector tag it mirrors, the exact DDL, and rules R1–R9. Read it before touching the DDL or any query against the table. The DDL file is a copy of §2 with `IF NOT EXISTS` added; keep the two in step.

Column names and types are the collector exporter's (R1) and are not ours to rename — PascalCase included. `ORDER BY`, `PARTITION BY`, `TTL`, indexes and the added `ProjectId` column are ours. Sort key: `(ProjectId, Timestamp, ServiceName)` — a deliberate divergence from upstream's leading `toStartOfFiveMinutes(Timestamp)` bucket, which buys little behind a tenant column and would break read-in-order for live tail; `idx_service` compensates for service-filtered queries.

`ProjectId` is `LowCardinality(String) DEFAULT ''`. The `DEFAULT` exists only so a stock exporter INSERT is *valid* — Bilis always writes the column explicitly (R2). It is clustering, never isolation (R3): do not describe the sort key as a tenancy boundary.

**Bilis is deployed and `otel_logs` holds real data**, so a DDL file may no longer be edited in place and expected to take effect: `CREATE TABLE IF NOT EXISTS` cannot alter a table that exists. A schema change now needs two things — the `CREATE` updated so a fresh install is correct, *and* a numbered `ALTER` file so a deployed one converges. Both clauses of the ALTER are guarded (`IF EXISTS` / `IF NOT EXISTS`), because the file re-runs on every boot and `docker-entrypoint.sh` runs `clickhouse:migrate` once per container role — a deploy can issue it three times at once. `0005_alter_otel_logs_body_index.sql` is the worked example.

Anything expensive stays out of `clickhouse:migrate` and gets its own command: `clickhouse:materialize-index` rebuilds index files across every existing part, which must happen once, deliberately, not on each boot.

There is still no backup (SCHEMA.md R7), so there is no restore path before a bad ALTER.

## Timezone: every request pins session_timezone=UTC

DateTime64 columns carry no timezone; ClickHouse parses timestamp strings in
the session timezone, which defaults to the SERVER timezone. The app formats
and parses all timestamps as naive UTC (the frontend appends `Z`), so
`ClickHouseClient::send()` pins `session_timezone=UTC` on every request.
Never remove it, and never format a timestamp for ClickHouse in any zone but
UTC. The Timestamp column is additionally declared `DateTime64(9, 'UTC')`
because session_timezone governs parsing and now() but NOT the rendering of a
naive DateTime64 column — without the column timezone, SELECTs return strings
in the server's timezone (verified on 26.9). Test: "every request pins the session timezone to UTC".

## Nested sub-columns are altered by their dotted name and Array type

`Events.Timestamp` inside `Events Nested (...)` is a real column called `Events.Timestamp`
of type `Array(DateTime64(9))`. To change it on a deployed table write
`ALTER TABLE otel_traces MODIFY COLUMN IF EXISTS \`Events.Timestamp\` Array(DateTime64(9, 'UTC'))`
— backticked dotted name, `Array(...)` wrapper, `IF EXISTS` for the per-role re-runs.
Verified on 26.9 (`0006_alter_otel_traces_events_timestamp.sql`): metadata only, instant,
and `SHOW CREATE TABLE` reflects it immediately. The timezone rule above applies to every
`DateTime64` we render, nested ones included — a naive `Events.Timestamp` rendered in the
server zone while the span `Timestamp` beside it rendered in UTC.

## A migrate file may carry a guarded INSERT … SELECT, but it must decide for itself

`0009_backfill_trace_index.sql` is the precedent: a backfill that re-runs on every boot
and self-limits with a scalar-subquery predicate in its own `WHERE`. Do not guard such a
statement on "the target is empty" — during a rolling deploy an old container keeps
inserting and feeds a newly created view before the backfill statement runs, so the target
is *not* empty and the whole history is skipped without a word. Compare what the target
should hold against what it does (there, `uniqExact(ProjectId, TraceId)` on both tables),
and make a spurious run harmless (an `AggregatingMergeTree` merges duplicate keys away).
Alias the aggregates away from the target's column names and map by position:
`min(Start) AS Start` over a table that has a `Start` column is `ILLEGAL_AGGREGATION`.

## Selects are bounded server-side; schema statements get a long timeout
`select()` sends `max_execution_time` = `clickhouse.timeout` and `cancel_http_readonly_queries_on_client_close=1`, so the server stops when PHP stops waiting. A timeout is code 159, which `isOverload()` maps to 503 or `unavailable`. `execute()` (migrate, materialize-index) uses `clickhouse.statement_timeout` (600 s) because the trace_index backfill runs at boot. Keep IDE SQL formatters off `database/clickhouse/*.sql`: one reflowed the DDL across lines, and ClickHouseMigrateCommandTest asserts exact strings.

## ClickHouse server must be >= 26.9 — 26.3 breaks deduplicated async inserts
ClickHouse 26.3 throws `Code: 49 Invalid partition key size: 0 (LOGICAL_ERROR) While executing WaitForAsyncInsert` when one async-insert flush holds a retried (already-written) batch next to new rows: every insert in that flush fails, the collector retries the same batch, and it loops for minutes (prod 2026-11-07..15, otel_logs + otel_metrics_sum). Reproduced on 26.3.63, absent on 26.9.28 with dedup still working. Turning dedup off (`deduplicate_insert`/`async_insert_deduplicate`) hides it but writes duplicates — never the fix. Keep `docker-compose.yml` on 26.9+, and re-run the concurrent dup+new async insert check before moving to any other version.

## A String parameter decodes backslash escapes
ClickHouse reads `App\timeout` bound as `{x:String}` with a tab in it. Pass any value that can hold a backslash (class names, paths, LIKE patterns) through `ClickHouseParameters::string()`. `Array(String)` values go through `stringArray()` only; escaping those twice breaks them.
