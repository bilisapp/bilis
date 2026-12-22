---
title: Overview
description: What Bilis is, how a log line and a span travel through it, what it does, and what it deliberately does not do.
order: 1
answer: Bilis is self-hosted storage and search for logs, traces and metrics. Applications send telemetry over OTLP/HTTP or plain JSON, ClickHouse stores it, and one web app searches it, groups exceptions into issues, runs uptime checks and sends alerts. Coding agents can read the same data over MCP. It runs on one server and is source-available.
---

There is one Laravel app and one ClickHouse database to operate, with a small
app database beside them for accounts and settings. You point your applications
at one host and find a line, and the request it belonged to, in one viewer.

## What v1 does

- **OTLP/HTTP ingest for logs, traces and metrics** — `POST /api/v1/logs`,
  `POST /api/v1/traces` and `POST /api/v1/metrics`, each accepting the JSON
  **and** the protobuf encoding, gzip or deflate compressed or not — plus a
  simple JSON fallback at `POST /api/v1/ingest` for log lines from anything
  without an OTel exporter. See [Endpoints](/docs/ingestion/endpoints),
  [Traces](/docs/ingestion/traces) and [Metrics](/docs/ingestion/metrics).
- **OTel-compatible ClickHouse tables.** The column names and types of
  `otel_logs`, `otel_traces` and the five `otel_metrics_*` tables are the ones the upstream OpenTelemetry
  ClickHouse exporter writes, so the storage layer is not a private format you
  would have to migrate out of.
- **A log viewer**: one query bar for full-text search and filters on service,
  level, trace and any attribute, with suggestions as you type, plus live tail.
  See [Log search](/docs/reference/log-search).
- **A trace viewer**: a trace list with live tail, a span waterfall per trace,
  and latency per service.
- **A metrics explorer**: one metric at a time, filtered by service and
  attributes and grouped by one of them — counters as rates, gauges as levels,
  histograms as p50 / p95 / p99.
- **Logs and traces linked both ways.** A log line carrying a trace id opens
  its trace's waterfall; a span in the waterfall opens the log viewer filtered
  to that exact trace and span.
- **Issues**: exceptions grouped by what broke rather than listed line by line,
  each with its stack trace, breadcrumbs, request context and events. Resolve or
  ignore one, and Bilis tells you if a resolved issue comes back.
- **Uptime checks**: HTTP(S) checks every one or five minutes, judged by several
  regions together, with incidents and certificate-expiry warnings. See
  [Uptime checks](/docs/reference/uptime).
- **An MCP server**: Claude, ChatGPT, Cursor and other MCP clients can read your
  logs, traces, metrics and alerts, and change nothing. See
  [MCP server](/docs/reference/mcp).
- **Autofix**: connect a GitHub repository and a model API key, and a coding agent
  works on an error with its log lines and trace, then opens a pull request for
  you to review. It is off until you enable it.
- **Alerting**: threshold rules over logs, traces and metrics, with
  Prometheus-style pending / firing / resolved states, delivered by email,
  Slack or a signed webhook. See [Alerting](/docs/reference/alerting).
- **Dashboards** of metric charts: save an explorer query as a card and arrange
  cards on as many dashboards as you need. See
  [Metric dashboards](/docs/reference/dashboards).
- **A Sentry-SDK-compatible endpoint** for shipping exceptions your app already
  catches, stored as error logs and grouped into issues. See
  [Sentry-compatible ingest](/docs/ingestion/sentry).
- **Projects and API keys.** A key belongs to exactly one project, and the
  project a log line, span or data point lands in is decided by the key that carried it —
  never by anything in the payload.

## What is not in v1

Said plainly, so you can plan around it:

- Dashboards hold [metric charts](/docs/reference/dashboards) only: no log or
  trace cards, and no saved searches. Alerting is threshold rules
  only — no anomaly detection, escalation or on-call.
- No eBPF collection, no S3 tiering, no ClickHouse replication.
- No self-serve billing. bilis.app has a Free plan with published limits; paid
  plans are arranged by contact; a self-hosted install has no plan at all.
- No OTLP over **gRPC** — HTTP only, in either encoding. Collectors and SDKs
  default to gRPC on port 4317, which is the most common reason a new install
  looks broken. See [Traces](/docs/ingestion/traces#grpc-is-not-supported).

> **Note:** these are scope decisions, not a roadmap countdown. If a feature
> above is load-bearing for you today, Bilis v1 is not the right tool yet.

## How a log line travels

1. Your app or collector POSTs a batch to `/api/v1/logs` or `/api/v1/ingest`
   with an API key.
2. The key resolves to a project. Bad records inside the batch are skipped and
   counted; the healthy ones still go through.
3. Rows are written to `otel_logs` with `async_insert=1` and
   `wait_for_async_insert=1` — the response comes back once they are written,
   and a failed write is a retryable `503`. See
   [Limits and behavior](/docs/reference/limits-and-behavior).
4. The viewer reads them back, filtered by project and time range.

## How a span travels

1. Your SDK or collector POSTs an OTLP export to `/api/v1/traces` with the same
   API key. Spans that cannot be parsed are skipped and reported in the OTLP
   `partialSuccess` response; the rest go through.
2. One row per span is written to `otel_traces`, on the same asynchronous
   insert path as the logs.
3. A materialized view folds each insert into `trace_summary` — one row per
   trace carrying its root operation, start and end, span count and error
   count. That is what the trace list reads, and it outlives the spans
   themselves: spans are kept for 30 days, summaries for 90.
4. The waterfall reads the spans back by trace id inside a time window; a log
   line whose `TraceId` matches links to it, and a span links back to the logs
   that were written under it.

## Next

- [Quickstart](/docs/getting-started/quickstart) — project, key, first line.
- [Endpoints](/docs/ingestion/endpoints) — the request and response contract.
- [Traces](/docs/ingestion/traces) — the span endpoint, per-SDK setup, and the
  Collector configuration for every signal.
- [Metrics](/docs/ingestion/metrics) — the metrics endpoint, temporality, and
  what the explorer draws for each metric type.
