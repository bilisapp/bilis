---
title: Ingest never blames the client
description: Why the Bilis ingest endpoints take what they can and count the rest instead of rejecting your batch, and what that costs us.
date: 2026-08-29
author: Samuel Vrablik
updated: 2026-12-21
answer: Bilis never answers a malformed log payload with 400. It stores the records it can read, skips the rest and returns the counts, because OTLP clients drop a batch on most 4xx codes. A storage failure answers 503 with Retry-After, so the client keeps the batch and sends it again. Success means the rows were written.
faq:
  - q: Why should a log ingest endpoint not return 400?
    a: Because the OTLP specification says a 400 must not be retried, so the client drops the whole batch, including the records that were fine. The process that produced the bad field has usually exited. Storing the good records and reporting a count of skipped ones loses far less.
  - q: Which HTTP status codes does an OTLP client retry?
    a: The OTLP/HTTP specification lists 408, 429, 502, 503 and 504 as retryable. All other 4xx and 5xx codes must not be retried. That is why Bilis reports a storage failure as 503 with a Retry-After header rather than as a 500 or a client error.
  - q: Does a 202 from Bilis mean the logs are stored?
    a: Yes, by default. The request waits for ClickHouse to write the batch, and a failed write answers 503 instead. It does not mean replicated or backed up: Bilis runs on a single node. Self-hosters who turn durable inserts off get an acknowledgement from the buffer instead.
---

A logging pipeline has one job at the edge: do not lose the line. Everything
else — the schema, the search, the retention — happens after the bytes are
safely somewhere. So the first rule we wrote down for Bilis was that ingest
never returns `400`.

## What that means in practice

Send a batch of a thousand records where three are malformed, and Bilis takes
the nine hundred and ninety-seven. The response is `202 Accepted` with the
counts:

```json
{
    "accepted": 997,
    "skipped": 3
}
```

That is the simple JSON endpoint. The [OTLP](/glossary/otlp) endpoints answer
`200` and carry the same count in `partialSuccess`.

Not an error. Not a partial failure your shipper has to interpret. A number
you can graph.

The whole contract, by condition:

| Condition                                    | `/api/v1/ingest`                | OTLP endpoints              |
| -------------------------------------------- | ------------------------------- | --------------------------- |
| Every record stored                          | `202` with counts               | `200`                       |
| Some records malformed                       | `202`, those counted as skipped | `200` with `partialSuccess` |
| Body cannot be read at all                   | `202`, one skipped              | `200` with `partialSuccess` |
| API key missing or unknown                   | `401`                           | `401`                       |
| Compression other than gzip or deflate       | `415`                           | `415`                       |
| Protobuf on an instance that switched it off | —                               | `415`                       |
| Too many requests                            | `429` with `Retry-After`        | `429` with `Retry-After`    |
| ClickHouse cannot take the write             | `503` with `Retry-After`        | `503` with `Retry-After`    |

The `4xx` rows are about the request, never about a record inside it.

## Why not just reject it?

Because the sender is almost never in a position to fix it. By the time a log
record reaches an ingest endpoint it has usually been through an SDK, a
collector, a queue and a retry — and the process that produced the bad field
exited some time ago. Rejecting the batch does not repair the record. It just
moves a fire from our side of the wire to yours, at the exact moment you are
already looking at a fire, which is why you are reading logs in the first
place.

## What it costs

> **Update, 21 December 2026:** the paragraph below describes how Bilis worked
> when this was published. Since November 2026 inserts use
> `wait_for_async_insert=1` by default, so a success means the rows were
> written, and a failed write is a `503` you can retry. The old behaviour is
> available with `CLICKHOUSE_DURABLE_INSERTS=false`. Written is still not
> replicated or backed up. See
> [Limits and behavior](/docs/reference/limits-and-behavior).

Honesty about what "success" means. A `202` from Bilis means _queued_, not
_durable_: writes go to ClickHouse with `async_insert=1` and
`wait_for_async_insert=0`, so the rows are accepted into a buffer rather than
committed to disk. We would rather say that plainly than let a `200` imply a
guarantee we are not making.

The one thing that does fail loudly is us. If ClickHouse is unreachable, the
endpoint answers `503` with a `Retry-After` header, because that is a
condition your shipper genuinely can act on — by holding onto the batch and
trying again.
