---
term: Span
title: What is a span in tracing?
description: A span is one timed operation inside a trace. Its fields, the five span kinds, status, events and links, explained with a real OTLP span.
answer: A span is the record of one operation inside a trace, such as an HTTP request, a database query or a function call. It has a name, a start and end time, its own ID, the trace ID it belongs to and, unless it is the root, the ID of its parent span.
updated: 2026-12-21
related: distributed-tracing, otlp, percentile-latency
resources: /tools/traceparent, /tools/timestamp-converter, /docs/ingestion/traces
faq:
    - q: What is the difference between a span and a trace?
      a: A span is one operation and a trace is the set of spans that share a trace ID. The trace has no record of its own in OpenTelemetry. It exists because its spans carry the same 16-byte trace ID, and its shape comes from each span naming its parent.
    - q: What is a root span?
      a: A root span is a span with no parent, so it marks where the trace began. It is typically the incoming request at the first instrumented service, or the start of a background job. Its duration is often close to the total time of the trace, although asynchronous work can continue after the root span has ended.
    - q: How many attributes should a span have?
      a: Add the facts you would filter or group by while investigating, such as route, status code, customer tier or queue name. High-cardinality values like order IDs are fine on spans, unlike on metrics. Avoid secrets, personal data and whole request bodies. SDKs can also limit the number of attributes and discard the excess.
---

If [distributed tracing](/glossary/distributed-tracing) is the method, the span is the data it is made of. This page is about the record itself: what is in it, and which fields people get wrong.

## A span as it is sent

This is one database query in the JSON encoding of [OTLP](/glossary/otlp):

```json
{
    "traceId": "4bf92f3577b34da6a3ce929d0e0e4736",
    "spanId": "00f067aa0ba902b7",
    "parentSpanId": "b9c7c989f97918e1",
    "name": "INSERT orders",
    "kind": 3,
    "startTimeUnixNano": "1797847200120000000",
    "endTimeUnixNano": "1797847200142000000",
    "attributes": [
        { "key": "db.system.name", "value": { "stringValue": "postgresql" } }
    ],
    "status": { "code": 0 }
}
```

A span stores no duration. You get it by subtraction: here 142 − 120 = 22 ms. The trace ID is 16 bytes, written as 32 hex characters, and the span ID is 8 bytes, written as 16. Neither may be all zeroes.

## Span kind

The kind says which side of a call the span describes. It lets a backend tell the time a caller waited apart from the time the server worked.

| Kind     | OTLP value | Direction | Style                | Example                      |
| -------- | ---------- | --------- | -------------------- | ---------------------------- |
| Internal | 1          | None      | In-process           | Rendering a template         |
| Server   | 2          | Incoming  | Request and response | Handling `POST /checkout`    |
| Client   | 3          | Outgoing  | Request and response | Calling a database or an API |
| Producer | 4          | Outgoing  | Deferred             | Publishing a job             |
| Consumer | 5          | Incoming  | Deferred             | Processing that job          |

One HTTP call between two instrumented services therefore produces two spans: a client span in the caller and a server span, its child, in the callee. If the client span took 120 ms and the server span 90 ms, the remaining 30 ms was spent outside the server's handler, for example on the network or in a queue.

## Status

Status has three values, and the default is the one you usually want.

- **Unset** is the default, and means no error was recorded.
- **Error** means the operation failed. It can carry a short description.
- **Ok** is an explicit statement by a developer that the operation succeeded, and it overrides an error status.

A common mistake is setting `Ok` on every span that did not throw. It adds nothing, and it stops anything later from marking the span as failed.

## Attributes, events and links

- **Attributes** are key and value pairs describing the whole operation, such as the route or the table name.
- **Events** are points in time inside the span. Recorded exceptions are the best-known example.
- **Links** connect a span to spans that are not its parent, often in other traces. A batch job that processes 50 messages has at most one parent, but it can link to all 50 senders.

## What deserves a span

Create a span for work that can be slow or can fail independently: network calls, queries, jobs and expensive computations. A span around every function makes the trace harder to read and more expensive to store. Automatic instrumentation usually covers the network calls, which leaves a few business operations to add by hand.

## How Bilis handles it

Bilis stores one row per span, including its events and links. A span with an invalid trace or span ID is refused and counted in the response, because it could never be found again. A span without a parent is treated as the root, and gives the trace its name in the list. The [traces guide](/docs/ingestion/traces) includes a `curl` command that sends one by hand.

## Sources

- [Tracing API](https://opentelemetry.io/docs/specs/otel/trace/api/), OpenTelemetry specification: span fields, ID sizes, span kinds, status rules and links.
- [Traces](https://opentelemetry.io/docs/concepts/signals/traces/), OpenTelemetry documentation: root spans, events and links.
- [OTLP specification](https://opentelemetry.io/docs/specs/otlp/), OpenTelemetry: JSON encoding of IDs and enums.
- [trace.proto](https://github.com/open-telemetry/opentelemetry-proto/blob/main/opentelemetry/proto/trace/v1/trace.proto), opentelemetry-proto repository: numeric values of the span kinds.
