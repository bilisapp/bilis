---
term: Distributed tracing
title: What is distributed tracing?
description: Distributed tracing follows one request across every service it touches. How context propagation and sampling work, with a worked waterfall example.
answer: Distributed tracing is a method of following a single request as it passes through several services. Each service records timed operations and passes a shared trace ID to the next one. A tracing backend joins those records into one timeline that shows which service was slow, which one failed, and what caused it.
updated: 2026-12-21
related: span, opentelemetry-logs, percentile-latency
resources: /tools/traceparent, /docs/ingestion/traces
faq:
    - q: What is the difference between distributed tracing and logging?
      a: Logs record individual events, each written on its own. Distributed tracing records operations with a start, an end and a parent, all tied to one request by a trace ID. Tracing shows the structure and timing of a request, while logs explain what happened at a given moment. Putting the trace ID in each log line connects them.
    - q: Do I need microservices to benefit from distributed tracing?
      a: No. A single application that calls a database, a cache and an external API already has enough moving parts. A trace shows how much of a slow request each call took, and it makes patterns such as a query repeated in a loop easy to see. Every additional service makes tracing more useful.
    - q: Why are some of my traces missing services?
      a: The usual cause is broken context propagation. If a service, proxy or queue does not forward the traceparent header, the next service starts a new trace. Other causes are a service that is not instrumented, services that make different sampling decisions, and an exporter that fails before the process exits.
---

A stack trace shows how one process reached an error. Distributed tracing does the same for a request that crosses processes, machines and queues, where no single process has the full story.

The unit it records is the [span](/glossary/span), one timed operation. That page covers what a span contains. This one covers how separate services end up describing the same request, and what you can read from the result.

## Reading a trace

Here is a checkout request that took 840 ms, drawn as a waterfall:

```text
gateway    POST /checkout          |████████████████████████████| 840 ms
checkout     create order           |███████████████████████████| 810 ms
postgres       INSERT orders        |█|                            22 ms
payments       charge card            |████████████████████████|  730 ms
bank API         POST /authorize      |███████████████████████|   702 ms
```

The caller waited 840 ms, and 702 ms of that, about 84%, was spent waiting for the bank's API. No amount of work on the database query would have helped: removing it entirely saves 22 ms. Average latency per service would not have told you this, because every service above the bank call looks slow too.

## How services share one trace

The connection is made by **context propagation**. When the gateway calls checkout, it sends its trace ID and its own span ID with the request. Checkout reuses the trace ID and records the gateway's span as the parent of its own.

Over HTTP the standard carrier is the W3C `traceparent` header. The [traceparent decoder](/tools/traceparent) explains it field by field. The same values have to travel through message queues and background jobs, usually as message metadata. Anything that drops them splits the trace in two.

## Sampling

Recording every request can cost more than it is worth, so many systems keep a share of them. Google's Dapper paper reports that keeping one trace in 1,024 still gave adequate data for high-volume services, and that low-traffic services could miss important events at that rate.

|                        | Head sampling                                   | Tail sampling                             |
| ---------------------- | ----------------------------------------------- | ----------------------------------------- |
| When it decides        | As early as possible, usually at the first span | After most or all spans have arrived      |
| Can keep every error   | No, the outcome is not known yet                | Yes                                       |
| Can keep slow requests | No                                              | Yes                                       |
| State required         | None                                            | Must hold spans until it decides          |
| Good default for       | Simple, predictable cost                        | Low error rates you cannot afford to miss |

With head sampling the decision travels in the header too, so that downstream services keep or drop the same traces. If each service decided separately, most kept traces would be incomplete.

## What tracing does not do

A trace explains one request. It does not tell you how many users were affected, which is a question for metrics such as [percentile latency](/glossary/percentile-latency). It also contains only what was instrumented: time spent in uninstrumented code appears as a gap inside the parent.

## How Bilis handles it

Bilis draws each trace as a waterfall, and links in both directions between a span and the log lines that carry its trace ID. It does not sample on the server, so any sampling happens in your SDK or Collector. By default spans are kept for 30 days and a one-row summary of each trace for 90. Setup per language is in the [traces guide](/docs/ingestion/traces).

## Sources

- [Trace Context](https://www.w3.org/TR/trace-context/), W3C Recommendation: the `traceparent` header and the definition of a distributed trace.
- [Context propagation](https://opentelemetry.io/docs/concepts/context-propagation/) and [Sampling](https://opentelemetry.io/docs/concepts/sampling/), OpenTelemetry documentation.
- [Dapper, a Large-Scale Distributed Systems Tracing Infrastructure](https://research.google.com/archive/papers/dapper-2010-1.pdf), Google, 2010.
