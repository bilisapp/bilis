@php
    use App\Services\Seo\StructuredData;

    /** @var array<string, int> $free */
    $days = number_format($free['retentionDays']);
    $summaryDays = number_format((int) config('legal.trace_summary_retention_days'));
    $requests = number_format($free['requestsPerMinute']);
    $anonymousRequests = number_format((int) config('security.ingest_rate_limit_unauthenticated'));

    $faq = [
        [
            'q' => 'Can Bilis alert me when something breaks?',
            'a' => 'Yes. Bilis evaluates threshold rules over logs, traces and metrics as often as every minute, and sends the result by email, Slack or a signed webhook. New and regressed issues can notify you without a rule. Bilis does not do on-call schedules, escalation or anomaly detection, so pair it with an on-call tool if you need those.',
        ],
        [
            'q' => 'Does Bilis support OTLP over gRPC?',
            'a' => 'No. Bilis accepts OTLP over HTTP only, as JSON or protobuf, for logs, traces and metrics. If your exporter only speaks gRPC, which usually means port 4317, send to an OpenTelemetry Collector and let the Collector export to Bilis with its otlphttp exporter.',
        ],
        [
            'q' => 'Does Bilis back up or replicate my data?',
            'a' => 'No. Bilis stores telemetry on a single ClickHouse node with no replication, and self-hosted Bilis does not make backups for you. A successful response means the batch was written, not that it was copied elsewhere. If you self-host, back the data up to object storage from the first day.',
        ],
        [
            'q' => 'How long does Bilis keep logs, traces and metrics?',
            'a' => "Bilis keeps logs, spans and metric data points for {$days} days by default, then deletes them automatically. Trace summaries, the rows behind the trace list, stay for {$summaryDays} days. Retention applies to a whole table rather than to one project, and on a self-hosted install you can change it with a ClickHouse ALTER statement.",
        ],
        [
            'q' => 'Can I use Bilis with my existing Sentry SDK?',
            'a' => 'Yes. Point the Sentry SDK\'s DSN at your Bilis project and its exceptions arrive as error logs. Bilis groups them into issues with a stack trace, breadcrumbs, an event count and a resolve button, and marks an issue as regressed when it comes back after being resolved.',
        ],
        [
            'q' => 'Can Bilis monitor whether my website is up?',
            'a' => 'Yes. Bilis checks an HTTP or HTTPS address every one or five minutes, can assert on the response, and warns before a TLS certificate expires. A failure that repeats opens an incident and notifies your channels. You can publish checks on a public status page. There are no browser tests and no checks for protocols other than HTTP.',
        ],
    ];
@endphp

<x-layouts.marketing
    title="Features"
    description="What Bilis does today: OpenTelemetry logs, traces and metrics, issues, alerts, uptime checks, an MCP server for coding agents, and the honest limits."
    current="features"
>
    <x-public.json-ld :nodes="[StructuredData::software(__('public/home.faq.entries.what.a'))]" />

    {{-- The page a sceptical engineer reads after the landing page.

         No shader band here: the hero's job on the landing page is to make a
         claim, and this page's job is to substantiate one. It opens on the
         page ground and gets straight to the ledger, using the same grammar —
         numbered mono section labels, hairline dividers, alternating card
         bands — so the two read as one site. --}}
    <section class="mx-auto max-w-content px-6 pt-16 pb-12 sm:pt-20">
        <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Features</p>

        <h1 class="mt-4 max-w-3xl text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
            Everything Bilis does, and nothing it does not.
        </h1>

        <p class="mt-5 max-w-2xl text-sm leading-relaxed text-muted-foreground sm:text-base">
            Bilis keeps every log line, span and metric your systems produce on hardware you own,
            and gets you to the one that explains what went wrong. Nothing about it asks you to
            trust a format, a vendor, or a landing page: everything below is in the product today,
            and the limits are stated plainly.
        </p>

        {{-- A contents strip. The page is long on purpose; the reader should
             be able to skip to the part they came for. --}}
        <nav aria-label="On this page"
             class="mt-8 flex flex-wrap gap-x-6 gap-y-2 border-t border-border pt-5 font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase">
            @foreach ([
                '01' => ['label' => 'Ingest', 'href' => '#ingest'],
                '02' => ['label' => 'Storage', 'href' => '#storage'],
                '03' => ['label' => 'The viewer', 'href' => '#viewer'],
                '04' => ['label' => 'Issues and alerts', 'href' => '#act'],
                '05' => ['label' => 'Dashboards', 'href' => '#dashboard'],
                '06' => ['label' => 'Projects and keys', 'href' => '#projects'],
                '07' => ['label' => 'Running it', 'href' => '#running'],
                '08' => ['label' => 'Honest limits', 'href' => '#limits'],
                '09' => ['label' => 'Out on purpose', 'href' => '#scope'],
                '10' => ['label' => 'Questions', 'href' => '#questions'],
            ] as $number => $entry)
                <a href="{{ $entry['href'] }}"
                   class="flex items-center gap-2 transition-colors hover:text-foreground">
                    <span class="text-foreground/40">{{ $number }}</span>
                    {{ $entry['label'] }}
                </a>
            @endforeach
        </nav>
    </section>

    {{-- 01 — Ingest --}}
    <section id="ingest"
             class="scroll-mt-20 border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '01', 'label' => 'Ingest'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">If your stack can emit it, Bilis can take
                it</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                Your applications already know how to talk to Bilis. Logs, spans and metrics, whatever dialect
                they speak — getting them in is a configuration change rather than a rewrite. One API
                key per project, standard OpenTelemetry tables underneath, and a promise that a bad
                payload never becomes your problem.
            </p>

            @include('marketing.features.endpoints')

            <div class="mt-10 grid gap-8 sm:grid-cols-2">
                <div>
                    <h3 class="text-base font-semibold tracking-tight">OTLP/HTTP, JSON and protobuf</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        Standard OTLP, so any exporter you already run works unchanged — including the
                        SDKs that only speak protobuf (Go, Java, .NET, Rust), which Bilis decodes
                        itself with nothing to install. Unknown fields are skipped rather than refused,
                        so a newer collector keeps working against an older Bilis. And if you ever want
                        the binary endpoint off, it is one environment variable.
                    </p>
                </div>

                <div>
                    <h3 class="text-base font-semibold tracking-tight">A plain JSON endpoint, and a Sentry-shaped
                        one</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        If you would rather not run a collector,
                        <code class="font-mono text-xs">/api/v1/ingest</code> takes one JSON object or a list
                        of them; only the message is required. And if your application already reports
                        exceptions through a Sentry SDK, point its DSN here instead and those exceptions
                        land as <code class="font-mono text-xs">ERROR</code>
                        records beside the logs that explain them, grouped into issues you can
                        resolve.
                    </p>
                </div>

                <div>
                    <h3 class="text-base font-semibold tracking-tight">The coding agent, as well as the app</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        Claude Code has OpenTelemetry built in, so pointing it here is configuration
                        rather than a plugin: every prompt, tool call, token and dollar it spends lands
                        beside the logs and traces of the application it is editing, with the turn
                        that took nine seconds showing you whether the time went into the model or the
                        tools. Prompt text stays redacted unless you ask for it.
                        <a href="{{ route('docs.show', ['section' => 'ingestion', 'page' => 'claude-code']) }}"
                           class="underline underline-offset-2 hover:text-foreground">Set it up &rarr;</a>
                    </p>
                </div>
            </div>

            {{-- The round trip, not a snippet: the same shape the landing page
                 uses, showing the never-blame-the-client contract rather than
                 asserting it. --}}
            <div class="mt-10 overflow-hidden rounded-xl border border-border bg-background">
                <div class="flex items-center justify-between gap-4 border-b border-border px-4 py-2">
                    <span class="font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase">Request</span>

                    <button type="button"
                            hidden
                            data-copy="features-ingest-request"
                            class="-mr-1.5 rounded px-1.5 py-0.5 font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase transition-colors hover:bg-accent hover:text-accent-foreground">
                        <span data-copy-idle>Copy</span>
                        <span data-copy-done
                              hidden
                              class="text-severity-debug">Copied</span>
                    </button>
                </div>

                <div class="overflow-x-auto px-4 py-4">
<pre id="features-ingest-request"
     class="font-mono text-xs leading-relaxed"
     data-copy-text='curl -X POST https://bilis.example.com/api/v1/ingest -H "Authorization: Bearer bilis_KEY" -H "Content-Type: application/json" -d "[{\"message\":\"Card declined for order 41902\",\"level\":\"error\",\"service\":\"checkout\"},{\"message\":\"\"}]"'><span class="text-muted-foreground"># Two records. One of them has no usable message.</span>
curl -X POST https://bilis.example.com/api/v1/ingest \
  -H <span class="text-severity-debug">"Authorization: Bearer bilis_&hellip;"</span> \
  -H <span class="text-severity-debug">"Content-Type: application/json"</span> \
  -d '<span class="text-severity-debug">[{"message":"Card declined for order 41902","level":"error","service":"checkout"},{"message":""}]</span>'</pre>
                </div>

                <div class="border-t border-border px-4 py-3">
                    <span class="font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase">
                        Response <span class="text-severity-debug">202 Accepted</span>
                    </span>
                    <pre class="mt-2 overflow-x-auto font-mono text-xs leading-relaxed">{"accepted":<span class="text-severity-info">1</span>,"skipped":<span class="text-severity-info">1</span>}</pre>
                </div>
            </div>

            <div class="mt-8 grid gap-x-12 gap-y-3 sm:grid-cols-2">
                <ul class="divide-y divide-border border-t border-border">
                    @foreach ([
                        'Ingest never returns 400 for a bad payload — bad records are skipped and counted',
                        'OTLP reports the skipped ones through partialSuccess, still 200',
                        'A storage failure is 503 with Retry-After, because exporters retry 5xx and drop 4xx',
                    ] as $item)
                        <li class="flex items-baseline gap-3 py-2.5 text-sm">
                            <span class="font-mono text-severity-debug"
                                  aria-hidden="true">+</span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>

                <ul class="divide-y divide-border border-t border-border">
                    @foreach ([
                        'Compressed bodies just work — gzip and deflate are inflated for you, up to 32 MB',
                        "Throttled per key: {$requests} requests a minute, {$anonymousRequests} without a key — both configurable",
                        'Retries are safe: an identical re-sent batch is deduplicated, never double-stored',
                    ] as $item)
                        <li class="flex items-baseline gap-3 py-2.5 text-sm">
                            <span class="font-mono text-severity-debug"
                                  aria-hidden="true">+</span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="mt-6 text-sm text-muted-foreground">
                <a href="{{ route('docs.show', ['section' => 'ingestion', 'page' => 'endpoints']) }}"
                   class="underline underline-offset-2 hover:text-foreground">The full request and response contract
                    &rarr;</a>
            </p>
        </div>
    </section>

    {{-- 02 — Storage --}}
    <section id="storage"
             class="scroll-mt-20">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '02', 'label' => 'Storage'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">Your data stays yours, in a format everything can
                read</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                Logs live in <code class="font-mono text-xs">otel_logs</code>, spans in
                <code class="font-mono text-xs">otel_traces</code>, metrics in one
                <code class="font-mono text-xs">otel_metrics_*</code> table per type — tables whose column names and types
                belong to the OpenTelemetry project rather than to us, pinned to an upstream release and
                re-checked on every upgrade. Any tool that understands that standard, from your scripts to
                your AI assistants, can read your data today. And if you ever leave, leaving is a
                <code class="font-mono text-xs">SELECT</code>, not a migration project.
            </p>

            <div class="mt-8 grid gap-x-12 gap-y-10 sm:grid-cols-2">
                <div>
                    <p class="font-mono text-[11px] tracking-[0.18em] text-muted-foreground uppercase">Theirs, and left
                        alone</p>

                    <ul class="mt-3 divide-y divide-border border-t border-border">
                        @foreach ([
                            'Timestamp, TraceId, SpanId, TraceFlags',
                            'SeverityText, SeverityNumber, ServiceName, Body',
                            'ResourceAttributes, ScopeAttributes, LogAttributes',
                            'ScopeName, ScopeVersion, EventName, schema URLs',
                        ] as $item)
                            <li class="flex items-baseline gap-3 py-2.5 font-mono text-xs">
                                <span class="text-severity-debug"
                                      aria-hidden="true">+</span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div>
                    <p class="font-mono text-[11px] tracking-[0.18em] text-muted-foreground uppercase">Ours, and
                        documented</p>

                    <ul class="mt-3 divide-y divide-border border-t border-border">
                        @foreach ([
                            'A ProjectId column, written only from the authenticated key',
                            'ORDER BY (ProjectId, Timestamp, ServiceName)',
                            'PARTITION BY day, so expiry is a partition drop rather than a rewrite',
                            "A {$days}-day TTL by default — {$summaryDays} for trace summaries — and the indexes search runs on",
                        ] as $item)
                            <li class="flex items-baseline gap-3 py-2.5 text-sm">
                                <span class="font-mono text-severity-debug"
                                      aria-hidden="true">+</span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <p class="mt-8 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                The project a line belongs to is decided by the API key that carried it and never by anything
                in the payload — a resource attribute named <code class="font-mono text-xs">project.id</code>
                is just an attribute. A success is only sent once the batch is written; if the write
                fails, the answer is a <code class="font-mono text-xs">503</code> your exporter retries.
            </p>
        </div>
    </section>

    {{-- 03 — The viewer --}}
    <section id="viewer"
             class="scroll-mt-20 border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '03', 'label' => 'The viewer'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">From “something is wrong” to the line that
                explains it</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                Nothing to learn before your first search. You ask the way you think — a project, a window
                of time, a service, a severity — and the answer comes back fast because the storage was designed for
                exactly that question. There is no way to write a search that quietly scans the whole table.
            </p>

            <div class="mt-8 grid gap-x-12 gap-y-8 sm:grid-cols-2">
                <div>
                    <h3 class="text-base font-semibold tracking-tight">Filters that match how you think</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        Type a word, or narrow by service, level and the attributes your app sends:
                        <code class="font-mono text-xs">level:error @http.route:/checkout</code>. Suggestions
                        fill in the names. Every filter lives in the URL, so the search that found the answer
                        is a link you can paste into the incident channel.
                        <a href="{{ route('docs.show', ['section' => 'reference', 'page' => 'log-search']) }}"
                           class="text-foreground underline underline-offset-4">See the query language</a>.
                    </p>
                </div>

                <div>
                    <h3 class="text-base font-semibold tracking-tight">Search the text of every line</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        Full-text over every log body, case-insensitive, backed by an index built for it.
                        One thing worth knowing before you type: a plain word matches <span
                            class="text-foreground">whole words</span>, so
                        <code class="font-mono text-xs">time</code> does not find
                        <code class="font-mono text-xs">timeout</code>. Add a star,
                        <code class="font-mono text-xs">time*</code>, and it does.
                    </p>
                </div>

                <div>
                    <h3 id="traces"
                        class="scroll-mt-20 text-base font-semibold tracking-tight">Every trace, drawn as a waterfall</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        Spans in order, durations to scale, the failing span marked — you see where the
                        request spent its time instead of guessing. Behind it, the trace list shows each
                        trace's root operation, duration, span count and errors, with a live tail and a
                        per-service latency view for spotting the service that is quietly getting slower.
                    </p>
                </div>

                <div>
                    <h3 class="text-base font-semibold tracking-tight">Two signals, one click apart</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        A log line that carries a trace id links straight to its waterfall, and a span links
                        back to the logs filtered to that exact trace. The error and the slow query that
                        caused it stop being two investigations.
                    </p>
                </div>

                <div>
                    <h3 class="text-base font-semibold tracking-tight">Metrics, read the way they were sent</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        Pick a metric, narrow it by service and attributes, and split it by one of them.
                        Counters come back as rates with restarts accounted for, gauges as levels, and
                        histograms as p50, p95 and p99 — the chart does the arithmetic the metric type
                        calls for, so you do not have to know it.
                    </p>
                </div>

                <div>
                    <h3 class="text-base font-semibold tracking-tight">Watch the deploy as it happens</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        Leave the live tail open and new lines arrive at the top under the filters you
                        already set. Scroll back to read, and the stream waits for you instead of fighting
                        you for the scroll position.
                    </p>
                </div>

                <div>
                    <h3 class="text-base font-semibold tracking-tight">Everything the line knows</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        Severity is the only colour on the page, so the eye goes to what matters. Expand any
                        line for its full body and every attribute that arrived with it — trace and span ids
                        included, one click from the waterfall they belong to. Older pages load a hundred
                        lines at a time, as fast as you can read.
                    </p>
                </div>
            </div>

            <div class="mt-10 overflow-hidden rounded-xl border border-border bg-background">
                <picture>
                    <source media="(prefers-color-scheme: dark)"
                            srcset="/screenshot-trace-dark.webp">
                    <img src="/screenshot-trace-light.webp"
                         alt="A trace waterfall in Bilis: a deploy request across three services, each span's duration drawn to scale, with a detail panel listing the selected span's attributes."
                         width="1440"
                         height="900"
                         loading="lazy"
                         decoding="async">
                </picture>
            </div>

            <div class="mt-6 overflow-hidden rounded-xl border border-border bg-background">
                <picture>
                    <source media="(prefers-color-scheme: dark)"
                            srcset="/screenshot-logs-dark.webp">
                    <img src="/screenshot-logs-light.webp"
                         alt="The Bilis log viewer: severity-coloured log lines under a volume histogram, with full-text search, scope, time-window and severity filters above the stream."
                         width="1440"
                         height="900"
                         loading="lazy"
                         decoding="async">
                </picture>
            </div>
        </div>
    </section>

    {{-- 04 — What it does with what it found --}}
    <section id="act"
             class="scroll-mt-20">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '04', 'label' => 'Issues and alerts'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">It tells you, so you do not have to be looking</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                A viewer only helps once somebody opens it. These are the parts that reach you, or your agent, first.
            </p>

            <ul class="mt-8 divide-y divide-border border-t border-b border-border">
                @foreach ([
                    'Issues' => 'Repeated exceptions become one issue with its stack trace, breadcrumbs, tags and event count. Resolve it, ignore it, or see it marked as regressed when it comes back.',
                    'Alerts' => 'Threshold rules over logs, traces and metrics, sent to email, Slack or a signed webhook. Recommended rules, such as error spikes, slow services and full disks, are set up for the data you send, and yours to tune or turn off.',
                    'Uptime checks' => 'An HTTP(S) request every one or five minutes, with assertions on the response and a warning before the certificate expires. Repeated failures open an incident that links to the project\'s logs. A public status page can show the checks you choose. Self-hosted, you run the probe.',
                    'Autofix' => 'Opt in per repository, and an agent takes an error, its stack and the failing trace, writes a fix and opens a pull request for you to review.',
                    'MCP server' => 'Eleven read-only tools that let Claude Code, Cursor and other clients search logs, open traces, chart metrics and list what is firing.',
                ] as $title => $body)
                    <li id="{{ ['Uptime checks' => 'uptime', 'MCP server' => 'mcp'][$title] ?? strtolower($title) }}"
                        class="scroll-mt-20 grid gap-1 py-4 sm:grid-cols-[13rem_1fr] sm:gap-6">
                        <span class="text-sm font-medium">{{ $title }}</span>
                        <span class="text-sm leading-relaxed text-muted-foreground">{{ $body }}</span>
                    </li>
                @endforeach
            </ul>

            <p class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-muted-foreground">
                <a href="{{ route('docs.show', ['section' => 'reference', 'page' => 'alerting']) }}"
                   class="underline underline-offset-2 hover:text-foreground">How alert rules work &rarr;</a>
                <a href="{{ route('docs.show', ['section' => 'reference', 'page' => 'uptime']) }}"
                   class="underline underline-offset-2 hover:text-foreground">How a check is judged &rarr;</a>
                <a href="{{ route('features.mcp') }}"
                   class="underline underline-offset-2 hover:text-foreground">The MCP server &rarr;</a>
            </p>
        </div>
    </section>

    {{-- 05 — Dashboards --}}
    <section id="dashboard"
             class="scroll-mt-20 border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '05', 'label' => 'Dashboards'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">Open the app, know how things are</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                Every team starts with a built-in overview that needs no setup and answers the first
                questions you would have built a dashboard for. Beside it, save any metric chart to
                dashboards of your own. Those hold metric charts only, not logs or traces.
            </p>

            <ul class="mt-8 divide-y divide-border border-t border-b border-border">
                @foreach ([
                    'Volume and errors' => 'Lines and error-level lines over the last day, against the day before, with the change stated as a percentage — or as nothing at all when there is no prior day to compare against.',
                    'Recurring failures' => 'The error bodies that came back most often, so the loudest thing is at the top rather than buried a thousand lines down.',
                    'Service liveness' => 'Every service that has reported, when it was last seen, and a sparkline of its recent volume and errors. A service that has gone quiet is marked quiet, because silence is the failure mode a log viewer hides best.',
                    'Retained storage' => 'Rows and bytes on disk per project, largest first, read from ClickHouse itself rather than estimated.',
                    'Ingest budget' => 'What each API key has spent against the rate limit in the current minute — the limiter\'s own rolling counter, labelled as such and never charted over time.',
                ] as $title => $body)
                    <li class="grid gap-1 py-4 sm:grid-cols-[13rem_1fr] sm:gap-6">
                        <span class="text-sm font-medium">{{ $title }}</span>
                        <span class="text-sm leading-relaxed text-muted-foreground">{{ $body }}</span>
                    </li>
                @endforeach
            </ul>

            <p class="mt-6 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                When ClickHouse cannot be reached the cards say so rather than showing zeros, which is a
                distinction that matters at three in the morning.
            </p>

            {{-- The viewer is not the only way in. One line points an agent at
                 the same data, read-only; the MCP page makes that case. --}}
            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                Or read none of it yourself: connect the assistant you already code with over
                <a href="{{ route('features.mcp') }}"
                   class="font-medium text-foreground underline underline-offset-4">MCP</a>
                and it searches the logs and opens the traces on your behalf, read-only.
            </p>
        </div>
    </section>

    {{-- 06 — Projects, teams and keys --}}
    <section id="projects"
             class="scroll-mt-20">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '06', 'label' => 'Projects and keys'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">A leaked key is a small problem, not a
                breach</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                Projects belong to a team, and everything you look at in the app is scoped to the team you
                are in. Each project issues its own API keys, and a key authorises exactly one thing:
                writing telemetry into its own project. It comes in two halves — issued together, revoked
                together, sharing one rate limit.
            </p>

            <div class="mt-8 grid gap-x-12 gap-y-8 sm:grid-cols-2">
                <div class="rounded-xl border border-border bg-card p-5">
                    <p class="font-mono text-[11px] tracking-[0.18em] text-muted-foreground uppercase">Secret half</p>
                    <p class="mt-2 font-mono text-sm">bilis_&hellip;</p>
                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                        For collectors, shippers, anything that can set a header. Only a sha256 of it is
                        stored, so the plaintext is shown exactly once and there is no way to read it back.
                    </p>
                </div>

                <div class="rounded-xl border border-border bg-card p-5">
                    <p class="font-mono text-[11px] tracking-[0.18em] text-muted-foreground uppercase">Public half</p>
                    <p class="mt-2 font-mono text-sm">bilis_pk_&hellip;</p>
                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                        Stored in plaintext and always readable on the project page, because it is built into
                        a DSN — a credential in a URL is already disclosed, and hashing it would only make the
                        URL unrecoverable.
                    </p>
                </div>
            </div>

            <p class="mt-8 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                Neither half can read a log line, list a project, or touch anything else — so a leaked
                public key costs you junk in one project's stream, not access to your data. For anything
                running in a browser there is a second lock that is not on the key at all: a per-project
                origin allow list, with an empty list meaning no page may post.
            </p>

            <p class="mt-6 text-sm text-muted-foreground">
                <a href="{{ route('docs.show', ['section' => 'ingestion', 'page' => 'api-keys']) }}"
                   class="underline underline-offset-2 hover:text-foreground">How keys are issued and revoked &rarr;</a>
            </p>
        </div>
    </section>

    {{-- 07 — Running it --}}
    <section id="running"
             class="scroll-mt-20 border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '07', 'label' => 'Running it'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">You can run the whole thing yourself</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                Bilis is self-hosted, and that is not a fallback: there is no per-gigabyte bill at the end
                of a noisy month, and what retention costs you is disk you already pay for. There is a
                hosted service at bilis.app with a
                <a href="{{ route('pricing') }}"
                   class="underline underline-offset-2 hover:text-foreground">Free plan whose limits are
                    published</a>
                and anything larger arranged by contact — no checkout, no self-serve billing. Running it
                yourself stays first-class and free, and has no plan at all.
            </p>

            <div class="mt-8 overflow-hidden rounded-xl border border-border bg-background">
                <div class="flex items-center justify-between gap-4 border-b border-border px-4 py-2">
                    <span class="font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase">The entire configuration</span>

                    <button type="button"
                            hidden
                            data-copy="features-clickhouse-env"
                            class="-mr-1.5 rounded px-1.5 py-0.5 font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase transition-colors hover:bg-accent hover:text-accent-foreground">
                        <span data-copy-idle>Copy</span>
                        <span data-copy-done
                              hidden
                              class="text-severity-debug">Copied</span>
                    </button>
                </div>

                <div class="overflow-x-auto px-4 py-4">
<pre id="features-clickhouse-env"
     class="font-mono text-xs leading-relaxed"
     data-copy-text="CLICKHOUSE_SCHEME=http
CLICKHOUSE_HOST=127.0.0.1
CLICKHOUSE_PORT=8123
CLICKHOUSE_DATABASE=bilis
CLICKHOUSE_USERNAME=default
CLICKHOUSE_PASSWORD=

php artisan clickhouse:migrate">CLICKHOUSE_SCHEME=<span class="text-severity-debug">http</span>
CLICKHOUSE_HOST=<span class="text-severity-debug">127.0.0.1</span>
CLICKHOUSE_PORT=<span class="text-severity-debug">8123</span>
CLICKHOUSE_DATABASE=<span class="text-severity-debug">bilis</span>
CLICKHOUSE_USERNAME=<span class="text-severity-debug">default</span>
CLICKHOUSE_PASSWORD=

<span class="text-muted-foreground"># Create or update the log table. Idempotent, so it is safe on every deploy.</span>
php artisan clickhouse:migrate</pre>
                </div>
            </div>

            <div class="mt-8 grid gap-8 sm:grid-cols-3">
                <div>
                    <h3 class="text-base font-semibold tracking-tight">No stack to operate</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        One app and one database. No Grafana, no Loki, no agent mesh, nothing in between.
                        Fewer moving parts means fewer 3 a.m. surprises — and the whole system fits in one
                        engineer's head.
                    </p>
                </div>
                <div>
                    <h3 class="text-base font-semibold tracking-tight">Nothing exotic to install</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        No drivers, no PHP extensions, nothing to bolt on. And if the database underneath
                        ever overloads, Bilis fails fast and asks exporters to retry rather than falling
                        over quietly.
                    </p>
                </div>
                <div>
                    <h3 class="text-base font-semibold tracking-tight">Readable before you trust it</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                        The whole thing is
                        <a href="{{ config('bilis.github_url') }}"
                           class="underline underline-offset-2 hover:text-foreground"
                           target="_blank"
                           rel="noopener noreferrer">open on GitHub</a>, including the schema
                        document that governs the table. You can read exactly what happens to a log line before
                        you point anything at it.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 08 — Honest limits --}}
    <section id="limits"
             class="scroll-mt-20">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '08', 'label' => 'Honest limits'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">The parts a demo would leave out</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                These are properties of the design, not bugs waiting on a release. They are the things you
                would find out in week two, so they are here in minute one.
            </p>

            <ul class="mt-8 divide-y divide-border border-t border-b border-border">
                @foreach ([
                    'Written is not backed up' => 'A 200 or 202 is only sent once the batch is in the table, and a failed write is a 503 your exporter retries. What that cannot cover is the machine: one node, no replication, and the last few seconds of writes live in the page cache before the disk has them. A power cut can take those, and a lost disk takes everything. Back up the volume.',
                    'Retention is one table-wide TTL' => "{$days} days by default, dropped a whole partition at a time. Spans and metric data points get the same {$days}; trace summaries — the rows behind the trace list — keep {$summaryDays}, so a trace outlives its own waterfall. It is a property of the ClickHouse tables, not a per-project setting.",
                    'Search is token-based' => 'A plain word of three or more letters and digits matches whole tokens, case-insensitively, over the log body. A * matches part of a word and quotes match a phrase, both more slowly. There are no regular expressions.',
                    'One node, and no replication' => 'Plain MergeTree on a single box. Replication needs Keeper, and a replicated table with unreachable Keeper goes read-only — a failure mode without redundancy on one machine. Replication would not be a backup anyway; back the table up to object storage from day one.',
                    'Volume control belongs to the sender' => 'Bilis stores what arrives. There is no server-side sampling and no ingest-side downsampling, and none is planned — dropping data you deliberately sent is a surprising way to protect a disk you own. Filter and sample in the SDK or collector instead.',
                    'The rate limit shapes requests, not volume' => 'It counts HTTP requests per key, so a well-batched project can still fill the disk without ever seeing a 429. There is no per-project ingest quota yet.',
                ] as $title => $body)
                    <li class="grid gap-1 py-4 sm:grid-cols-[15rem_1fr] sm:gap-6">
                        <span class="text-sm font-medium">{{ $title }}</span>
                        <span class="text-sm leading-relaxed text-muted-foreground">{{ $body }}</span>
                    </li>
                @endforeach
            </ul>

            <p class="mt-6 text-sm text-muted-foreground">
                <a href="{{ route('docs.show', ['section' => 'reference', 'page' => 'limits-and-behavior']) }}"
                   class="underline underline-offset-2 hover:text-foreground">Limits and behavior, including sizing
                    &rarr;</a>
            </p>
        </div>
    </section>

    {{-- 09 — Scope --}}
    <section id="scope"
             class="scroll-mt-20 border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '09', 'label' => 'Out on purpose'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">What Bilis does not do, and what to use instead</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                The omissions are named rather than left to be discovered. These are decisions about scope,
                not a list of things on the way.
            </p>

            <ul class="mt-8 divide-y divide-border border-t border-b border-border">
                @foreach ([
                    'On-call and escalation' => 'An on-call tool, fed by an alert webhook. Bilis notifies your channels; it does not hold a rota, escalate or wait for an acknowledgement.',
                    'Logs and traces on dashboards' => 'A bookmark. Dashboards hold metric charts, and every log or trace filter is already a link you can save and share.',
                    'Browser tests' => 'A synthetic monitoring product. Uptime checks here are HTTP(S) requests with assertions.',
                    'OTLP over gRPC' => 'A Collector, which already bridges that hop. PHP is a poor gRPC server and this will not change.',
                    'eBPF collection, S3 tiering, replication' => 'A larger platform. All three add operating surface a one-box deployment cannot pay for.',
                    'Self-serve billing' => 'A conversation. bilis.app has a Free plan with published limits and no card; a team that outgrows it writes to us and we size something. There is no checkout, and self-hosting stays first-class and free.',
                ] as $item => $instead)
                    <li class="grid gap-1 py-4 sm:grid-cols-[15rem_1fr] sm:gap-6">
                        <span class="text-sm font-medium">{{ $item }}</span>
                        <span class="text-sm leading-relaxed text-muted-foreground">{{ $instead }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 10 — Questions --}}
    <div id="questions"
         class="mx-auto max-w-content scroll-mt-20 px-6 py-16 sm:py-20">
        @include('marketing.partials.section-label', ['number' => '10', 'label' => 'Questions'])

        <x-public.faq :entries="$faq"
                      heading="Questions about what Bilis does"
                      class="mt-4" />
    </div>

    {{-- Closing --}}
    <section class="border-t border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            <h2 class="text-xl font-semibold tracking-tight">Point something at it</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                A project, a key, and one line of curl is the whole first run — your own logs in the viewer
                within minutes, and the quickstart does not ask you to install a collector first.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                @auth
                    @if ($team = auth()->user()->currentTeam)
                        <a href="{{ route('dashboard', $team) }}"
                           class="rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                            Open the app
                        </a>
                    @endif
                @else
                    <a href="{{ route('register') }}"
                       class="rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                        Create an account
                    </a>
                @endauth

                <a href="{{ route('docs.show', ['section' => 'getting-started', 'page' => 'quickstart']) }}"
                   class="rounded-md border border-border px-5 py-2.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground">
                    Read the quickstart
                </a>

                <a href="{{ config('bilis.github_url') }}"
                   class="flex items-center gap-2 rounded-md border border-border px-5 py-2.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                   target="_blank"
                   rel="noopener noreferrer">
                    <x-icons.github class="size-4" />
                    Read the source
                </a>
            </div>
        </div>
    </section>

    @push('scripts')
        {{-- The marketing bundle, for the copy buttons. The shader and live-tail
             modules find no hook on this page and no-op. Still no Inertia. --}}
        @vite('resources/js/marketing/marketing.ts')
    @endpush
</x-layouts.marketing>
