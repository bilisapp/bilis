---
term: OTLP
title: What is OTLP?
description: OTLP is the OpenTelemetry Protocol, the wire format that carries logs, traces and metrics. Ports, paths, encodings and retry rules, with a real request.
answer: OTLP, the OpenTelemetry Protocol, is the standard way to send logs, traces and metrics from an application or collector to a backend. It defines the message schema in Protocol Buffers, two transports (gRPC and HTTP), and the rules for acknowledging, partially rejecting and retrying a batch of telemetry.
updated: 2026-12-21
related: opentelemetry-logs, span, metric-temporality
resources: /tools/otel-collector-config, /docs/ingestion/endpoints, /docs/ingestion/traces
faq:
    - q: What is the difference between OTLP ports 4317 and 4318?
      a: Port 4317 is the default for OTLP over gRPC and port 4318 is the default for OTLP over HTTP. The payload schema is the same on both. A client that speaks gRPC to 4318, or HTTP to 4317, fails to connect properly unless the server accepts both transports on one port, which the specification allows but does not require.
    - q: Is OTLP the same thing as OpenTelemetry?
      a: No. OpenTelemetry is the whole project, including the APIs, SDKs, semantic conventions and the Collector. OTLP is only the protocol those parts use to move telemetry. A program can send OTLP without using an OpenTelemetry SDK, and an OpenTelemetry SDK can export in formats other than OTLP.
    - q: Can I send OTLP with curl?
      a: Yes, over HTTP with the JSON encoding. Send a POST request to the signal's path, such as /v1/logs, with the Content-Type header set to application/json and an export request as the body. Trace and span ids must be hex strings, and 64-bit integers such as timestamps are written as decimal strings.
---

OTLP answers one question: how does telemetry get from here to there? It does not say what a log record or a span _means_. That is the job of the data models, such as the one described under [OpenTelemetry logs](/glossary/opentelemetry-logs). OTLP is the envelope and the delivery rules.

## How an export works

The protocol has a single operation, `Export`. A client sends a batch for one signal and the server answers it. Clients can be SDKs inside an application or an OpenTelemetry Collector passing data along.

Each batch is grouped twice, so shared facts are sent once: first by **resource** (which service or host produced it), then by **scope** (which library recorded it). This is a complete, valid log export:

```http
POST /v1/logs HTTP/1.1
Host: collector.example.com:4318
Content-Type: application/json

{
  "resourceLogs": [{
    "resource": {"attributes": [
      {"key": "service.name", "value": {"stringValue": "checkout"}}
    ]},
    "scopeLogs": [{
      "scope": {"name": "checkout.payments"},
      "logRecords": [{
        "timeUnixNano": "1797847200123456789",
        "severityNumber": 17,
        "severityText": "ERROR",
        "body": {"stringValue": "Card declined for order 41902"}
      }]
    }]
  }]
}
```

The timestamp is in nanoseconds and is quoted because 64-bit integers are strings in this encoding. You can check one with the [timestamp converter](/tools/timestamp-converter).

## gRPC or HTTP

Both transports carry the same Protobuf schema. They differ in what your network has to support.

|                   | OTLP/gRPC            | OTLP/HTTP                                      |
| ----------------- | -------------------- | ---------------------------------------------- |
| Default port      | 4317                 | 4318                                           |
| Encoding          | Binary Protobuf      | Binary Protobuf or JSON                        |
| Content type      | gRPC's own           | `application/x-protobuf` or `application/json` |
| Addressed by      | gRPC service         | Path: `/v1/logs`, `/v1/traces`, `/v1/metrics`  |
| HTTP version      | HTTP/2               | HTTP/1.1 or HTTP/2                             |
| "Try again later" | Status `UNAVAILABLE` | Status 408, 429, 502, 503 or 504               |

HTTP is usually the easier choice behind an ordinary reverse proxy or load balancer, and it can be tested with `curl`. gRPC suits internal links between services that already use it.

## What the status code tells the client

Response codes decide whether data survives, so they matter more here than in most APIs:

- **200** means the batch was accepted. If some records were refused, the body carries `partialSuccess` with a count, and the client must not resend.
- **408, 429, 502, 503 and 504** are retryable. The client should honour `Retry-After`, or back off exponentially when that header is missing.
- **Every other 4xx or 5xx** is permanent. The client must not retry, so the batch is dropped.

The last rule causes quiet data loss: a server that answers 400 because one record is malformed has told the client to throw away the good records too. A `500` is not on the retryable list either.

## Two encoding details that break clients

OTLP's JSON is Protobuf's standard JSON mapping with exceptions. `traceId` and `spanId` are hex, not base64. Enum values are integers, so a server span has `"kind": 2` and not `"kind": "SPAN_KIND_SERVER"`. A generic Protobuf-to-JSON converter, left on its defaults, gets both wrong.

## How Bilis handles it

Bilis accepts OTLP over HTTP only, as JSON or binary Protobuf. There is no gRPC endpoint, so a gRPC client needs a Collector in between. The paths sit under `/api`, for example `/api/v1/logs`. Malformed records are skipped and counted in `partialSuccess`, and a storage failure answers 503 with `Retry-After`. The [endpoint reference](/docs/ingestion/endpoints) has the details, and the [Collector config generator](/tools/otel-collector-config) writes the exporter block.

## Sources

- [OTLP specification](https://opentelemetry.io/docs/specs/otlp/), OpenTelemetry: transports, ports, paths, JSON encoding, partial success and retryable codes.
- [OTLP JSON log example](https://raw.githubusercontent.com/open-telemetry/opentelemetry-proto/main/examples/logs.json), opentelemetry-proto repository.
