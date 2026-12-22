---
term: Log aggregation
title: What is log aggregation?
description: Log aggregation collects logs from every server and service into one searchable place. The pipeline stages, a worked example and what it costs to skip.
answer: Log aggregation is the practice of collecting log records from every server, container and service into one central store, where they share a format and can be searched together. It typically has four stages, which are collecting, transporting, normalising and storing. It replaces logging in to each machine to read its files.
updated: 2026-12-21
related: structured-logging, log-retention, opentelemetry-logs
resources: /tools/otel-collector-config, /tools/log-cost-calculator, /docs/ingestion/server-agent, /docs/ingestion/shippers
faq:
    - q: What is the difference between log aggregation and log management?
      a: Log aggregation is the part that gets logs from many sources into one place in one format. Log management is the wider job, which also covers how long logs are kept, who may read them, how they are analysed and how they are disposed of. Aggregation is usually the first step of it.
    - q: Do I need log aggregation for a single server?
      a: Often not for searching, because journalctl or grep on one machine is quick. It still helps in two cases, namely when the server itself fails and takes its log files with it, and when containers are replaced on every deploy and their output disappears with them.
    - q: Should an application send logs directly or write them to stdout?
      a: Both work. Writing to stdout keeps the application simple and lets the platform route the stream, which is the twelve-factor recommendation. Sending directly from the logging library preserves structure and trace ids without parsing. If you send directly, keep a local copy so that a network failure does not lose lines.
---

A request that touches three services leaves evidence in three places. Log aggregation puts that evidence side by side, in time order, so that one search finds it.

## What it looks like in practice

A customer reports that order 41902 failed. These lines exist on three different hosts:

```text
web-1      10:00:00.118 INFO  gateway   POST /checkout order=41902
app-3      10:00:00.131 WARN  payments  provider timeout, retry 1 order=41902
app-3      10:00:02.140 ERROR payments  provider timeout, giving up order=41902
worker-2   10:00:02.155 INFO  mailer    queued "payment failed" order=41902
```

Without aggregation you need to know which hosts were involved, have access to all of them, and merge the output by eye. With it, a search for `41902` returns the four lines in this order. It takes 2.037 seconds from first to last, and the gap between the two `payments` lines shows where nearly all of it went.

## The four stages

| Stage            | What happens                                                           | What goes wrong                             |
| ---------------- | ---------------------------------------------------------------------- | ------------------------------------------- |
| Collect          | An agent tails files or the journal, or the application sends directly | Containers exit before their output is read |
| Transport        | Batches travel over the network with retries                           | No disk buffer, so an outage loses lines    |
| Normalise        | Timestamps, levels and fields are mapped to one shape                  | Local times without a zone sort incorrectly |
| Store and search | Records are indexed, queried and expired                               | Volume grows until the disk is full         |

Normalising is the stage teams tend to skip and regret. If one service writes `WARNING`, another `warn` and a third `4`, no single filter finds all three. [Structured logging](/glossary/structured-logging) at the source removes most of that work, and the [log level table](/tools/log-levels) covers the rest.

## Compared with reading files on the host

|                        | Files on each host         | Aggregated logs                           |
| ---------------------- | -------------------------- | ----------------------------------------- |
| Search across services | One host at a time         | One query                                 |
| After a host is lost   | Logs are lost with it      | Lines already sent survive                |
| Access control         | Shell access to production | Access to the log tool                    |
| Delay                  | None                       | Usually the batching interval             |
| Extra cost             | None                       | Storage, network and something to operate |

The right-hand column is not free. A central store is another system that can fail, so keep a short local copy of important logs.

## A word with two meanings

In security documents, _aggregation_ can mean something else. NIST's log management guide defines **event aggregation** as consolidating similar entries into a single entry with a count, for example turning a thousand lines from one port scan into one line. That reduces volume by discarding detail. Log aggregation in the sense used here keeps every line and only changes where it lives.

## How Bilis handles it

Bilis is a central store of this kind. It receives logs over [OTLP](/glossary/otlp), from a simple JSON endpoint, from a Laravel log channel, or from a [Linux agent](/docs/ingestion/server-agent) that reads the systemd journal. It runs on a single node without replication or built-in backups, so its volume needs backing up like any other database. To estimate the disk you need, use the [log volume calculator](/tools/log-cost-calculator).

## Sources

- [Guide to Computer Security Log Management, SP 800-92](https://nvlpubs.nist.gov/nistpubs/Legacy/SP/nistspecialpublication800-92.pdf), NIST: log management infrastructure and the definition of event aggregation.
- [The Twelve-Factor App: Logs](https://12factor.net/logs): logs as event streams routed by the environment.
- [OpenTelemetry logging](https://opentelemetry.io/docs/specs/otel/logs/), OpenTelemetry specification: collecting from files and sending directly.
