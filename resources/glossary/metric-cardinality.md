---
term: Metric cardinality
title: What is metric cardinality?
description: Metric cardinality is the number of time series a metric creates. How to calculate it, why one label can multiply it by 10,000, and how to reduce it.
answer: Metric cardinality is the number of unique time series a metric produces, one for each distinct combination of its label or attribute values. The upper bound is the product of the number of values each label can take. High cardinality raises memory, storage and query cost, whatever the level of traffic.
updated: 2026-12-21
related: metric-temporality, percentile-latency, structured-logging
resources: /docs/ingestion/metrics
faq:
    - q: What counts as high cardinality for a metric?
      a: It depends on the system, but Prometheus publishes a guideline. It suggests keeping the cardinality of a metric below 10 where possible, limiting metrics above that to a handful, and looking for another solution when one exceeds 100 or could grow that large. The clearest warning sign is a label with no upper limit on its values.
    - q: Why should user IDs not be metric labels?
      a: Every user would create a new time series for every combination of the other labels, and the number grows for as long as you gain users. Ten thousand users multiply a metric's worst case by ten thousand. Record the user ID on a log line or a span, where one more distinct value costs almost nothing.
    - q: Does more traffic increase metric cardinality?
      a: Not directly. A counter incremented a million times a minute is still one time series and exports one data point per interval. Cardinality grows when new label values appear, for example new routes, new hosts or new customers. Traffic matters only when it brings values that have not been seen before.
---

A metric looks like one thing on a chart but is stored as many. `http.server.requests` with a `method` label is one series for `GET`, another for `POST`, and so on. Cardinality is the count of those series.

## Working it out

Multiply the number of values each label can take:

| Label         | Distinct values | Running product |
| ------------- | --------------- | --------------- |
| `method`      | 4               | 4               |
| `route`       | 30              | 120             |
| `status_code` | 6               | 720             |
| `instance`    | 10              | 7,200           |
| `user_id`     | 10,000          | 72,000,000      |

The first four labels give at most 7,200 series. At one export per minute that is 7,200 × 1,440 = 10,368,000 data points a day, which is manageable. Adding `user_id` raises the limit to 72 million series.

This is the worst case. Real numbers are lower, since not every user calls every route on every instance. The growth is still set by the product, which is why a single label can take down a metrics store that was healthy the day before.

Histograms cost more again. In Prometheus's classic format every bucket is its own series, plus one for the sum and one for the count, so a histogram with 12 buckets including `+Inf` is 14 series per label combination.

## Which labels are safe

| Usually safe                   | Usually not               |
| ------------------------------ | ------------------------- |
| HTTP method                    | User, order or request ID |
| Route template: `/orders/{id}` | Raw path: `/orders/41902` |
| Status code or class           | Error message text        |
| Region or availability zone    | Client IP address         |
| Queue name                     | Full SQL statement        |

The test is whether you can write down every possible value today. If users, customers or attackers can invent new ones, the label has no limit. The raw path is the trap people hit most often, because it looks bounded until a crawler requests thousands of URLs that do not exist.

## What happens at the limit

OpenTelemetry SDKs have a safety valve. The specification sets a default limit of 2,000 attribute combinations per metric. Measurements beyond it are not lost, but they are all combined into one series carrying `otel.metric.overflow = true`. The total stays correct while the breakdown does not. If you see that attribute in your data, a label is out of control.

The limit applies within each SDK instance. A hundred processes with 2,000 series each still send 200,000 to the backend.

## Reducing it

1. **Drop the label at the source.** An OpenTelemetry view can keep only the attributes you list.
2. **Replace values with groups.** Use the route template instead of the path, or `5xx` instead of each code.
3. **Move the detail to another signal.** Put the user ID on the [span](/glossary/span) or in a [structured log](/glossary/structured-logging) line. Those record individual events, so distinct values are expected there.

What you must not do is remove a label you alert on. If the question is "which region is failing?", `region` has to stay.

## How Bilis handles it

Bilis stores one row per data point and sets no cardinality limit on ingest, so the cost of a runaway label is disk space and slower charts. One chart reads at most 500 series and draws at most 10 groups, and it says how many it left out. The [metrics guide](/docs/ingestion/metrics) has a sizing section based on the number of series and the export interval.

## Sources

- [Metric and label naming](https://prometheus.io/docs/practices/naming/) and [Instrumentation](https://prometheus.io/docs/practices/instrumentation/), Prometheus documentation: unbounded labels and the guideline figures.
- [Metric types](https://prometheus.io/docs/concepts/metric_types/), Prometheus documentation: the series behind a classic histogram.
- [Metrics SDK](https://opentelemetry.io/docs/specs/otel/metrics/sdk/), OpenTelemetry specification: the default cardinality limit and the overflow attribute.
