---
term: Structured logging
title: What is structured logging?
description: Structured logging writes each event as named fields instead of a sentence. The same event as text, logfmt and JSON, plus rules for naming fields.
answer: Structured logging is the practice of writing each log event as a set of named fields, usually JSON, instead of a free-form sentence. A program can then filter, group and count by any field without parsing text. The message stays short and constant, while the values that change go into fields of their own.
updated: 2026-12-21
related: opentelemetry-logs, log-aggregation, metric-cardinality
resources: /tools/log-levels, /docs/reference/log-search, /docs/ingestion/shippers
faq:
    - q: Is structured logging the same as JSON logging?
      a: No. JSON is the most common encoding for structured logs, but the idea is the named fields and not the syntax. Key and value pairs in the logfmt style, syslog structured data and OpenTelemetry log records are structured too. A JSON object holding one long sentence in a single message field is JSON but hardly structured.
    - q: Which fields should every log line have?
      a: A timestamp with a time zone, a severity level, the service name and a short message are the minimum. Add the trace ID and span ID when a request is being traced, and the identifiers you would search by, such as an order or job ID. For errors, include the exception type and stack trace.
    - q: Does structured logging make logs larger?
      a: Uncompressed, usually yes, because field names repeat on every line. That repetition also compresses well, particularly in stores that keep each field in its own column. The larger risk is adding many fields nobody uses, so measure your own volume before and after instead of relying on a general figure.
---

The difference is easiest to see with one event written three ways.

**Plain text:**

```text
2026-12-21 10:00:02 ERROR Card declined for order 41902 after 3 attempts (2009ms)
```

**logfmt**, a line of key and value pairs:

```text
ts=2026-12-21T10:00:02.140Z level=error msg="Card declined" order_id=41902 attempts=3 duration_ms=2009
```

**JSON**, one object per line:

```json
{
    "timestamp": "2026-12-21T10:00:02.140Z",
    "level": "error",
    "message": "Card declined",
    "service": "checkout",
    "order_id": "41902",
    "attempts": 3,
    "duration_ms": 2009,
    "trace_id": "4bf92f3577b34da6a3ce929d0e0e4736",
    "span_id": "00f067aa0ba902b7"
}
```

A person can read all three. Now ask a question: _how many declines took longer than two seconds?_ For the first line you write a regular expression that breaks when someone rewords the message. For the other two, you compare a number.

## What changes in practice

|                        | Unstructured                                    | Structured                     |
| ---------------------- | ----------------------------------------------- | ------------------------------ |
| Finding one order      | Text search, which also matches 41902 elsewhere | `order_id` equals 41902        |
| Counting by cause      | Regular expression per message                  | Group by a field               |
| Rewording a message    | Can break searches and alerts                   | Fields are unaffected          |
| Multi-line stack trace | Often split into separate events                | One field in one event         |
| Reading in a terminal  | Comfortable                                     | Needs a formatter such as `jq` |

The last row is a real cost. Many teams print readable text in development and JSON in production, from the same logger calls.

## Keep the message constant

This is the habit that makes the most difference. Compare two calls:

```python
logger.error(f"Card declined for order {order_id}")              # a new message every time
logger.error("Card declined", extra={"order_id": order_id})      # one message, one field
```

The first produces as many different messages as there are orders. The second produces one, so counting it, grouping it or alerting on it takes no parsing.

## Naming fields

- **Pick one name per fact.** `user_id`, `userId` and `uid` in three services make three separate fields.
- **Put the unit in the name** where the type does not show it: `duration_ms`, not `duration`.
- **Keep types stable.** If `status` is a number in one service and a string in another, comparisons fail in one of them.
- **Borrow names when they exist.** OpenTelemetry's semantic conventions define many, such as `http.route`. For trace context in JSON logs, its specification recommends top-level `trace_id` and `span_id`.
- **Leave out secrets.** Logging a whole request object is the usual way passwords and tokens end up in a log store.

High-cardinality values are welcome here. An order ID belongs on a log line even though it would be a mistake as a metric label, for the reasons given under [metric cardinality](/glossary/metric-cardinality).

## An older idea than OpenTelemetry

Syslog has had this since 2009. RFC 5424 defines a `STRUCTURED-DATA` part, so that a message can carry `[exampleSDID@32473 iut="3" eventID="1011"]` next to its text. [OpenTelemetry logs](/glossary/opentelemetry-logs) are the current shared model, with typed attributes and severity numbers.

## How Bilis handles it

Fields sent as OTLP attributes, or in `context` on the simple JSON endpoint, are stored as attributes and can be filtered with `@order_id:41902` or `@duration_ms:>2000`. Attribute values are stored as text, and compared as numbers when you use `>` or `<`. JSON sent as a string inside the message is kept as text and not unpacked, so map the fields before sending. The [search reference](/docs/reference/log-search) lists the operators.

## Sources

- [RFC 8259](https://www.rfc-editor.org/rfc/rfc8259), IETF: the JSON data interchange format.
- [RFC 5424](https://www.rfc-editor.org/rfc/rfc5424), IETF: the syslog protocol and `STRUCTURED-DATA`.
- [Trace context in non-OTLP log formats](https://opentelemetry.io/docs/specs/otel/compatibility/logging_trace_context/), OpenTelemetry specification: `trace_id` and `span_id` field names.
- [logfmt](https://brandur.org/logfmt), brandur.org: the key and value format and its origin at Heroku.
