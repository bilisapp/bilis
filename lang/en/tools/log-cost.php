<?php

return [
    'title' => 'Log volume & cost calculator',
    'description' => 'Turn events per second into GB a day, estimate a per-GB log management bill, and see how much disk the same logs need when you self-host.',
    'heading' => 'Log volume & cost calculator',
    'answer' => 'Log volume is events per second × average event size × 86,400 seconds a day. At 200 events a second and 500 bytes each, that is 8.64 GB a day and about 259 GB a month. Enter your own rate to see the volume, a per-GB vendor bill and the disk the same logs need self-hosted.',

    'fields' => [
        'eps' => ['label' => 'Events per second', 'hint' => 'Average across the day, not the peak.'],
        'size' => ['label' => 'Average event size (bytes)', 'hint' => 'Uncompressed, as sent — a JSON log line is often 300–1,000.'],
        'retention' => ['label' => 'Retention (days)', 'hint' => 'How long a line stays searchable.'],
        'ingest' => ['label' => 'Price per ingested GB ($)', 'hint' => 'The per-GB part of the bill.'],
        'index' => ['label' => 'Price per million indexed events ($)', 'hint' => 'The per-event part, for the retention above.'],
        'ratio' => ['label' => 'Compression ratio on disk', 'hint' => 'Columnar storage of logs: commonly 5–15×. Measure yours.'],
    ],
    'submit' => 'Calculate',

    'result' => [
        'events_day' => 'Events a day',
        'events_month' => 'Events a month',
        'ingested_day' => 'Ingested a day',
        'ingested_month' => 'Ingested a month',
        'bill' => 'Per-GB SaaS bill',
        'per_month' => '/ month',
        'per_year' => ':amount a year',
        'ingest_line' => 'Ingest — :volume × :price',
        'index_line' => 'Indexing — :events events × :price/M',
        'self_hosted' => '{1} Self-hosted, the same :count day|[2,*] Self-hosted, the same :count days',
        'on_disk' => 'on disk',
        'disk_note' => ':raw of raw logs held at once, compressed :ratio×. The bill is whatever that server costs you — it does not grow per gigabyte.',
    ],

    'explainer' => [
        ['h2' => 'How the numbers are worked out'],
        ['p' => 'Events a day is events per second × 86,400. Volume is events × average size, in decimal gigabytes (10<sup>9</sup> bytes) because that is the unit vendors bill in. A month is 30 days.'],
        ['p' => 'The SaaS bill follows the model most log vendors use: a price per gigabyte ingested, plus a price per million events kept searchable for a retention period. The defaults are Datadog\'s published list price for Log Management as checked on 9 October 2026 — $0.10 per ingested GB, and $1.70 per million events indexed with 15-day retention, billed annually ($2.55 on demand). Longer retention, other tiers and negotiated discounts change it; put in your own contract\'s numbers.'],
        ['p' => 'The self-hosted figure is disk, not money: the raw volume you would hold at any one time, divided by the compression ratio. Logs compress very well in a columnar store, because a column of timestamps, severities or service names is mostly repetition. Five to fifteen times is common; the real figure depends on how varied your messages are.'],
        ['h2' => 'How to measure your own inputs'],
        ['p' => 'For the rate, count a day of lines and divide by 86,400 — <code>wc -l</code> over a day\'s log file is enough. For the size, divide that file\'s bytes by its lines: <code>wc -c</code> then <code>wc -l</code>. If you already run ClickHouse, it will tell you the compression ratio of a table outright:'],
        ['code' => 'ratio'],
        ['h2' => 'Why the two answers grow differently'],
        ['p' => 'A per-GB bill grows in a straight line with every log line you add, which is why teams end up sampling, dropping debug logs or shortening retention to keep the invoice down. Disk grows too, but at a tenth of the rate and in steps you buy once. That difference is the reason <a href=":home">Bilis</a> exists: OpenTelemetry logs, traces and metrics on your own box, with no per-gigabyte line on any bill. <a href=":datadog">How Bilis compares to Datadog</a>, limits included.'],
    ],

    'faq' => [
        ['q' => 'How do I calculate log volume in GB per day?', 'a' => 'Multiply events per second by 86,400, then by the average event size in bytes, and divide by 1,000,000,000. For example, 1,000 events a second at 500 bytes each is 43.2 GB a day, or 1,296 GB over a 30-day month.'],
        ['q' => 'How much does Datadog log management cost per GB?', 'a' => 'Datadog\'s list price, checked on 9 October 2026, is $0.10 per ingested GB plus $1.70 per million log events indexed with 15-day retention, billed annually. The indexing part is usually the larger one: at 1,000 events a second of 500 bytes, it is $4,406 of a $4,536 monthly bill.'],
        ['q' => 'How much disk space do logs need when I self-host?', 'a' => 'Multiply the daily volume by the days you keep, then divide by the compression ratio. At 43.2 GB a day, 15 days of retention and tenfold compression, the logs take 64.8 GB. Leave headroom for merges, traces and metrics, and measure the ratio on your own data.'],
        ['q' => 'How large is an average log line?', 'a' => 'It depends on the format, so measure it: divide the bytes in a day\'s log file by its number of lines. A structured JSON line with a timestamp, level, service and a few attributes is often between 300 and 1,000 bytes before compression, and stack traces are far larger.'],
    ],
];
