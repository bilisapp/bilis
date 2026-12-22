---
term: Percentile latency
title: What is percentile latency (p50, p95, p99)?
description: Percentile latency is the response time a given share of requests stays within. How to calculate p50, p95 and p99, and why you cannot average them.
answer: Percentile latency is the response time that a given share of requests did not exceed. A p95 of 300 ms means 95% of requests finished in 300 ms or less, and 5% took longer. The p50 describes a typical request, while p95 and p99 describe the slow tail that an average hides.
updated: 2026-12-21
related: distributed-tracing, metric-cardinality, metric-temporality
resources: /tools/percentile-calculator, /tools/uptime-calculator, /docs/ingestion/metrics
faq:
    - q: What is the difference between p95 and p99 latency?
      a: The p95 is the time that 95% of requests stay within, so 1 in 20 is slower. The p99 leaves out only 1 in 100. The p99 shows rarer problems but needs more traffic to be meaningful, because with 100 requests it depends on one or two of them. Many teams watch both.
    - q: Can you average p99 values from several servers?
      a: No. An average of percentiles is not the percentile of the combined requests, because it ignores how many requests each server handled and how they were distributed. Combine the underlying data instead, either the raw durations or histogram buckets with the same boundaries, and calculate the percentile from the result.
    - q: Why is my average latency higher than my median?
      a: Latency is usually skewed. No request can take less than zero time, but a few can take very long, and those pull the average up without moving the median. An average well above the p50 is a sign of a slow tail, so look at the p95 and p99 next.
---

Ten requests, sorted by duration in milliseconds:

```text
42  45  47  48  50  52  55  60  95  1900
```

The average is 239.4 ms. No request took anything like that long: nine finished in under 100 ms and one took almost two seconds. Percentiles describe the same data without inventing a value.

## How to calculate one

The nearest-rank method is the simplest. Sort the values, multiply the count by the percentile, round up, and take the value at that position.

| Percentile   | Position in 10 values   | Result   | Meaning                                   |
| ------------ | ----------------------- | -------- | ----------------------------------------- |
| p50 (median) | 5th                     | 50 ms    | Half of requests were this fast or faster |
| p90          | 9th                     | 95 ms    | 1 in 10 was slower                        |
| p95          | 9.5, rounded up to 10th | 1,900 ms | The tail is visible                       |
| p99          | 9.9, rounded up to 10th | 1,900 ms | Same request again                        |

The last two rows show a limit. With ten samples, p95 and p99 are both simply the maximum. A p99 needs well over a hundred requests in the window before it says something the maximum does not. Other methods interpolate between neighbouring values, so two tools can report slightly different numbers for the same data. You can try your own values in the [percentile calculator](/tools/percentile-calculator).

## Why percentiles cannot be averaged

Two servers, one with p99 = 20 ms and one with p99 = 2,000 ms. The average is 1,010 ms. Here is what the true combined p99 can be, assuming every request on a server took the same time:

| Requests on the fast server | Requests on the slow server | Average of the two p99s | True p99 |
| --------------------------- | --------------------------- | ----------------------- | -------- |
| 9,950                       | 50                          | 1,010 ms                | 20 ms    |
| 9,800                       | 200                         | 1,010 ms                | 2,000 ms |

The averaged number is identical in both rows and wrong in both. The same applies to averaging one server's p99 over time.

## Percentiles from histograms

Storing every duration is expensive, so metrics systems count requests in buckets, and buckets can be added together. Take 1,000 requests:

| Bucket          | Requests | Running total |
| --------------- | -------- | ------------- |
| up to 100 ms    | 900      | 900           |
| 100 to 250 ms   | 80       | 980           |
| 250 to 500 ms   | 15       | 995           |
| 500 to 1,000 ms | 5        | 1,000         |

The p95 is request number 950, which is the 50th of 80 in the second bucket. Assuming an even spread inside it, the estimate is 100 + 150 × 50/80 = 193.75 ms. The true value could be anywhere from 100 to 250 ms. Bucket boundaries decide the precision, so place one at the threshold you care about.

## Small percentages, many users

The tail reaches more people than its name suggests. Google's _The Tail at Scale_ gives the example of a page that waits for 100 servers in parallel, each slow 1% of the time. The chance that at least one is slow is 1 − 0.99¹⁰⁰, or 63%. The rare case for one server is the normal case for the user.

To find out _why_ the tail is slow, open a slow request with [distributed tracing](/glossary/distributed-tracing). Keep failed requests apart, too, since fast errors make latency look better than it is.

## How Bilis handles it

Bilis shows p50, p95 and p99 for histogram metrics by merging the buckets first and interpolating as above. Quantiles calculated by the client, as in a summary metric, cannot be merged exactly and are marked approximate. For traces, it computes percentiles from span durations with an approximate algorithm. The [metrics guide](/docs/ingestion/metrics) lists what each metric type is drawn as.

## Sources

- [Service Level Objectives](https://sre.google/sre-book/service-level-objectives/) and [Monitoring Distributed Systems](https://sre.google/sre-book/monitoring-distributed-systems/), Google SRE book: percentiles instead of averages, and separating failed requests.
- [The Tail at Scale](https://cacm.acm.org/research/the-tail-at-scale/), Communications of the ACM, 2013: the 100-server example.
- [Histograms and summaries](https://prometheus.io/docs/practices/histograms/), Prometheus documentation: aggregation and estimation errors.
