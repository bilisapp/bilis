---
term: OpenTelemetry logs
title: What are OpenTelemetry logs?
description: OpenTelemetry logs are log records in one shared data model. The fields, how existing loggers fit in, and what changes compared with a plain log line.
answer: OpenTelemetry logs are log records that follow the OpenTelemetry log data model, a fixed set of fields including timestamp, severity number, body, attributes, resource and trace context. Existing logging libraries keep working. A bridge or collector maps what they write onto the model, so every service's logs share one shape.
updated: 2026-12-21
related: structured-logging, otlp, distributed-tracing
resources: /tools/log-levels, /docs/ingestion/severity, /docs/ingestion/shippers
faq:
    - q: Do I have to replace my logging library to use OpenTelemetry logs?
      a: No. OpenTelemetry was designed to work with existing logging libraries. You add a log appender, also called a bridge, that turns each call to your current logger into an OpenTelemetry log record, or you keep writing files and let the OpenTelemetry Collector read, parse and map them.
    - q: What is the difference between Timestamp and ObservedTimestamp?
      a: Timestamp is when the event happened, measured by the clock at the source, and it is optional. ObservedTimestamp is when the collection system first saw the event. For a log read from a file an hour late the two differ by an hour. Software that supports only one should use Timestamp and fall back to ObservedTimestamp.
    - q: How are OpenTelemetry logs linked to traces?
      a: Each log record has optional TraceId, SpanId and TraceFlags fields. When a line is written while a span is active, the SDK or logging bridge can fill them in. A backend can then show every log line from one request, or jump from an error line to the trace it belongs to.
---

OpenTelemetry took a different route with logs than with traces and metrics. For those it designed new APIs. For logs it accepted that every language already has loggers people use, and standardised the **record** instead of the logger.

This page is about that record. How records travel over the network is a separate subject, covered under [OTLP](/glossary/otlp).

## The fields of a log record

| Field                             | What it holds                               | Example                        |
| --------------------------------- | ------------------------------------------- | ------------------------------ |
| `Timestamp`                       | When the event happened, at the source      | `2026-12-21T10:00:00.123Z`     |
| `ObservedTimestamp`               | When the collection system saw it           | `2026-12-21T10:00:02.480Z`     |
| `SeverityNumber`                  | Severity as a number, 1 to 24               | `17`                           |
| `SeverityText`                    | The level as the source wrote it            | `ERROR`                        |
| `Body`                            | The message, as text or structured data     | `Card declined`                |
| `Attributes`                      | Facts about this one event                  | `order.id = 41902`             |
| `Resource`                        | What produced it, the same for every record | `service.name = checkout`      |
| `InstrumentationScope`            | The logger or library that emitted it       | `checkout.payments`            |
| `TraceId`, `SpanId`, `TraceFlags` | The request it happened inside              | `4bf92f35…`, `00f067aa…`, `01` |
| `EventName`                       | The class of event, if it has one           | `payment.declined`             |

Two distinctions do most of the work. **Resource and attributes** separate who is speaking from what happened: the host name belongs to the resource, the order number to the attributes. **Severity number and severity text** separate comparing from displaying. Python's `CRITICAL` and Log4j's `FATAL` are different words, and a number lets one filter treat them consistently. The [log level table](/tools/log-levels) lists the mappings.

## From a logger call to a record

Take an ordinary Python call:

```python
logger.error("Card declined", extra={"order.id": "41902"})
```

With an OpenTelemetry logging handler installed and a span active, the same call produces a record like this one, shown in the JSON form used for export:

```json
{
    "timeUnixNano": "1797847200123000000",
    "observedTimeUnixNano": "1797847200123000000",
    "severityNumber": 17,
    "severityText": "ERROR",
    "body": { "stringValue": "Card declined" },
    "attributes": [{ "key": "order.id", "value": { "stringValue": "41902" } }],
    "traceId": "4bf92f3577b34da6a3ce929d0e0e4736",
    "spanId": "00f067aa0ba902b7",
    "flags": 1
}
```

Nobody passed the trace id. It came from the active context, and it is the main practical gain over a plain log line: the record already knows which request it belongs to.

## Three ways to get there

1. **Bridge the logger.** A log appender inside the application emits records directly. No files, no parsing, and trace context is included.
2. **Read files or stdout.** The Collector's filelog receiver tails and parses them. The application barely changes, but parsing depends on the format being well defined.
3. **Call the Logs API.** Useful for emitting named events when the logging library cannot carry structured data.

The first gives the best records. The second is the realistic choice for software you do not control, such as a database or a proxy.

## How Bilis handles it

Bilis stores logs in a table whose columns follow the OpenTelemetry Collector's ClickHouse exporter: severity number and text, body, attributes, resource, scope and trace context. It keeps one time per record, using `Timestamp` first and `ObservedTimestamp` only when the first is missing. Logs that do not come from OpenTelemetry are mapped onto the same columns, as described in [severity](/docs/ingestion/severity) and [shippers](/docs/ingestion/shippers).

## Sources

- [Logs data model](https://opentelemetry.io/docs/specs/otel/logs/data-model/), OpenTelemetry specification: fields, severity ranges, timestamp fallback.
- [OpenTelemetry logging](https://opentelemetry.io/docs/specs/otel/logs/), OpenTelemetry specification: design approach, bridges and file collection.
- [Logs API](https://opentelemetry.io/docs/specs/otel/logs/api/), OpenTelemetry specification.
