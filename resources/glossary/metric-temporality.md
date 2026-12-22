---
term: Metric temporality
title: What is metric temporality?
description: Metric temporality says whether a counter reports a running total or only the change since the last export. Cumulative and delta compared, with examples.
answer: Metric temporality describes how a counter or histogram reports its values over time. Cumulative temporality sends the running total since a fixed start, so each point includes everything before it. Delta temporality sends only what was added since the previous export. Reading one as the other produces wrong rates.
updated: 2026-12-21
related: metric-cardinality, otlp, percentile-latency
resources: /docs/ingestion/metrics, /tools/otel-collector-config
faq:
    - q: Should I use cumulative or delta temporality?
      a: Use what your backend expects, and cumulative if it accepts both. It is the default for OpenTelemetry's OTLP exporter, it matches Prometheus, and it recovers from a lost export without losing the total. Choose delta when the backend requires it or when keeping state for many series uses too much memory in the application.
    - q: How do I change metric temporality in OpenTelemetry?
      a: Set the environment variable OTEL_EXPORTER_OTLP_METRICS_TEMPORALITY_PREFERENCE to cumulative, delta or lowmemory before the application starts. The default is cumulative. With delta, up-down counters still use cumulative, because their current level is normally what you want. Most SDKs also allow the preference to be set in code on the exporter.
    - q: Do gauges have temporality?
      a: No. A gauge reports a current value, such as a temperature or a queue length, and does not add anything up, so there is no running total or change to choose between. In OpenTelemetry, temporality applies to sums, histograms and exponential histograms.
---

Suppose a service handles 5 requests in the first minute, then 3, then none, then 7. It restarts, and handles 2 more. Both columns below describe exactly that:

| Minute              | Requests handled | Cumulative value | Delta value |
| ------------------- | ---------------- | ---------------- | ----------- |
| 1                   | 5                | 5                | 5           |
| 2                   | 3                | 8                | 3           |
| 3                   | 0                | 8                | 0           |
| 4                   | 7                | 15               | 7           |
| 5 (after a restart) | 2                | 2                | 2           |

To get a rate from cumulative data you subtract neighbouring points: 15 − 8 = 7 requests in minute 4, or about 0.117 per second. With delta data the subtraction is already done, and you divide by the interval.

## Reading it wrong

If a tool treats the cumulative column as deltas and adds it up for the first four minutes, it reports 5 + 8 + 8 + 15 = 36 requests instead of 15. In the opposite direction, subtracting neighbouring delta points gives nonsense, including negative rates. A chart that climbs for ever, or one that is wildly too high, is often a temporality mismatch.

## Restarts

Minute 5 shows the hard part of cumulative data. The total fell from 15 to 2, and a plain subtraction gives −13. The correct reading is that the counter was reset and 2 requests have arrived since.

OpenTelemetry makes this explicit with two timestamps on each point:

```json
{
    "name": "http.server.requests",
    "sum": {
        "aggregationTemporality": 2,
        "isMonotonic": true,
        "dataPoints": [
            {
                "startTimeUnixNano": "1797847200000000000",
                "timeUnixNano": "1797847440000000000",
                "asInt": "15"
            }
        ]
    }
}
```

`aggregationTemporality` is `1` for delta and `2` for cumulative. In a cumulative series the start time stays the same on every point until a reset. In a delta series it moves forward, and each point starts where the previous one ended.

## Cumulative and delta compared

|                           | Cumulative                              | Delta                                  |
| ------------------------- | --------------------------------------- | -------------------------------------- |
| Each point holds          | Total since the start                   | Change since the last export           |
| One export is lost        | The next point still has the full total | That interval's count is gone          |
| Process restart           | Must be detected as a reset             | Nothing to detect                      |
| Memory in the application | Remembers every series it has seen      | Can forget a series after exporting it |
| Adding up across time     | Subtract first                          | Add the points                         |
| Well-known example        | Prometheus                              | StatsD                                 |

The second row deserves an example. Lose the export for minute 2 and cumulative data reads 5, then 8, then 15: the total is still 15, and only the detail inside the gap is missing. Delta data reads 5, 0, 7, which adds up to 12. Three requests have vanished with nothing to show for it.

The memory row is the argument for delta. An application with many label combinations has to remember all of them to report totals, so the cost follows [metric cardinality](/glossary/metric-cardinality).

## Converting between them

Cumulative to delta needs the previous point of each series. Delta to cumulative needs a running total, and every point of a series must reach the same process, in order. That makes it awkward behind a load balancer with several collectors. Choosing the right setting in the SDK is simpler than converting later.

## How Bilis handles it

Bilis accepts both and stores the points as they arrive. When it draws a counter it converts cumulative data into a rate per series, treats a lower value or a changed start time as a reset, and reads delta data directly. You can leave the SDK default alone. The [metrics guide](/docs/ingestion/metrics) shows the setup for each language.

## Sources

- [Metrics data model](https://opentelemetry.io/docs/specs/otel/metrics/data-model/), OpenTelemetry specification: temporality, resets and gaps, delta-to-cumulative conversion.
- [OTLP metrics exporter](https://opentelemetry.io/docs/specs/otel/metrics/sdk_exporters/otlp/), OpenTelemetry specification: the default and the environment variable.
- [metrics.proto](https://raw.githubusercontent.com/open-telemetry/opentelemetry-proto/main/opentelemetry/proto/metrics/v1/metrics.proto), opentelemetry-proto repository: enum values.
