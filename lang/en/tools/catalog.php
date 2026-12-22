<?php

return [
    'log-cost' => [
        'name' => 'Log volume & cost calculator',
        'summary' => 'Events per second to GB a day, a per-GB SaaS bill, and the disk the same logs need on your own box.',
    ],
    'uptime' => [
        'name' => 'Uptime & error budget calculator',
        'summary' => 'An uptime target to allowed downtime a day, week, month and year, with its error budget and burn rate.',
    ],
    'collector-config' => [
        'name' => 'OTel Collector config generator',
        'summary' => 'A complete Collector YAML file for logs, traces and metrics, with memory limits, batching and a queue on disk.',
    ],
    'percentile' => [
        'name' => 'Percentile calculator',
        'summary' => 'p50, p90, p95 and p99 from histogram bucket bounds and counts, with the range the true value lies in.',
    ],
    'log-levels' => [
        'name' => 'Log levels, mapped',
        'summary' => 'Syslog, PSR-3, Python, Log4j, slog, pino, .NET and Ruby levels side by side, on the OpenTelemetry severity scale.',
    ],
    'traceparent' => [
        'name' => 'Traceparent decoder',
        'summary' => 'Decode, validate or generate a W3C Trace Context traceparent header.',
    ],
    'timestamp' => [
        'name' => 'Unix timestamp converter',
        'summary' => 'A date to its Unix timestamp, or an epoch timestamp to a date, in seconds, milliseconds, microseconds and nanoseconds.',
    ],
    'crawler-view' => [
        'name' => 'See a page without JavaScript',
        'summary' => 'Fetch any page the way a crawler does and read what arrives before a script runs: text, headings, links and meta tags.',
    ],
];
