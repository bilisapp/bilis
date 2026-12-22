@php
    use App\Services\Seo\StructuredData;

    /** @var list<\App\Services\Tools\LogVolumeEstimate> $examples */
    /** @var int $retentionDays */

    $money = fn (float $value): string => '$'.number_format($value, $value < 100 ? 2 : 0);
    $gigabytes = fn (float $value): string => $value >= 1000
        ? number_format($value / 1000, 1).' TB'
        : number_format($value, $value < 10 ? 1 : 0).' GB';

    /* The day the prices and the vendor facts below were last read on Datadog's own pages. */
    $checkedOn = '21 December 2026';
    $priced = $examples[1];
    $ingestPrice = '$'.number_format($priced->ingestPricePerGb, 2);
    $indexPrice = '$'.number_format($priced->indexPricePerMillion, 2);
    $bytesOnDisk = number_format($priced->averageEventBytes / $priced->compressionRatio);

    $rows = [
        ['Where it runs', 'Your own server, or the hosted Free plan at bilis.app.', 'Datadog\'s cloud. A bring-your-own-cloud option exists for logs.'],
        ['What logs cost', 'Self-hosted: the server. No per-GB or per-event charge.', "{$ingestPrice} per GB ingested, plus {$indexPrice} per million events indexed for {$priced->retentionDays} days."],
        ['Signals', 'Logs, traces, metrics, and exceptions grouped into issues.', 'Logs, traces, metrics and errors, plus real-user monitoring, security, profiling and more.'],
        ['Alerting', 'Rules over logs, traces and metrics, sent to email, Slack or a signed webhook. No on-call or escalation.', 'Monitors and notifications, with a separate On-Call product priced per seat.'],
        ['Uptime', 'HTTP(S) checks every one or five minutes, with assertions and certificate expiry. No browser tests.', 'API, browser and mobile app tests, priced per test run.'],
        ['Dashboards', 'A built-in overview, host charts, and team dashboards of metric charts only.', 'A full dashboard builder.'],
        ['AI agents', 'Built-in MCP server with eleven read-only tools; it runs on your server.', 'An MCP server hosted by Datadog, with tools that read and tools that write.'],
        ['How data gets in', 'OpenTelemetry over HTTP, plain JSON, Sentry SDKs, a one-line Linux agent. No gRPC.', 'The Datadog Agent and its integrations; OpenTelemetry is accepted too.'],
        ['Storage', 'OpenTelemetry\'s table layout in ClickHouse, readable with plain SQL.', 'Read through Datadog\'s UI and API.'],
        ['Scale', 'One node, no replication.', 'Built for very large fleets.'],
        ['Licence', 'Source-available (FSL-1.1-ALv2); each release becomes Apache 2.0 after two years.', 'A commercial service.'],
    ];

    $faq = [
        [
            'q' => 'What is a self-hosted alternative to Datadog?',
            'a' => 'Bilis is a self-hosted alternative to Datadog for logs, traces and metrics. It runs on one server you control, accepts OpenTelemetry over HTTP, and includes issues, alerts, uptime checks and an MCP server for coding agents. It does not replace Datadog\'s real-user monitoring, browser tests, security products or on-call scheduling.',
        ],
        [
            'q' => 'How much does Datadog charge for logs?',
            'a' => "Datadog's list price for Log Management is {$ingestPrice} per GB ingested plus {$indexPrice} per million events indexed with {$priced->retentionDays}-day retention, billed annually, as checked on {$checkedOn}. At ".number_format($priced->eventsPerSecond).' events a second of '.number_format($priced->averageEventBytes).' bytes each, that is about '.$money($priced->costPerMonth()).' a month before any discount.',
        ],
        [
            'q' => 'Is Bilis open source?',
            'a' => 'Bilis is source-available under the Functional Source License (FSL-1.1-ALv2): you can read, run and modify it, self-hosting included, and each release converts to Apache 2.0 two years after it ships. Until that conversion the licence is not OSI-approved, so we do not call it open source.',
        ],
        [
            'q' => 'Can I run Bilis and Datadog side by side?',
            'a' => 'Yes. An OpenTelemetry Collector can export the same logs, traces and metrics to Bilis and Datadog at once, so you can compare the two on real traffic before moving anything. Datadog keeps charging for what it receives while both are running.',
        ],
        [
            'q' => 'Does Bilis replace all of Datadog?',
            'a' => 'No. Bilis covers logs, traces, metrics, grouped exceptions, threshold alerts and HTTP uptime checks for a team\'s own services. If you rely on Datadog for on-call schedules, real-user monitoring, browser tests, security products or a large replicated fleet, Bilis does not replace those.',
        ],
        [
            'q' => 'How much disk space do self-hosted logs take?',
            'a' => 'For Bilis, plan on roughly 80–120 bytes per log line after compression. At 100 lines a second and 30-day retention, that is about 26 GB. The real figure depends on how long and how varied your messages are, so measure a day of your own logs before buying a disk.',
        ],
    ];
@endphp

<x-layouts.marketing title="Bilis vs Datadog: a self-hosted alternative"
                     description="Bilis vs Datadog for logs, traces and metrics: self-hosted on your own box with no per-GB bill, an MCP server for coding agents, and the honest limits."
                     current="compare">
    <x-public.json-ld :nodes="[StructuredData::breadcrumbs([
        ['name' => config('app.name'), 'url' => StructuredData::url()],
        ['name' => 'Bilis vs Datadog', 'url' => StructuredData::url(route('compare.datadog', absolute: false))],
    ])]" />

    <section class="mx-auto max-w-content px-6 pt-16 pb-12 sm:pt-20">
        <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Bilis vs Datadog</p>

        <h1 class="mt-4 max-w-3xl text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
            A self-hosted alternative to Datadog for logs, traces and metrics
        </h1>

        <p class="mt-5 max-w-2xl text-sm leading-relaxed text-muted-foreground sm:text-base">
            Choose Bilis if you want logs, traces, metrics and alerts for your own services on a server
            you control, with no per-gigabyte bill. Stay on Datadog if you need on-call schedules, browser
            tests, real-user monitoring or replication across a large fleet. Bilis runs on one node and does
            far less; Datadog does more and charges by volume.
        </p>
    </section>

    {{-- 01 — Which to choose --}}
    <section class="border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '01', 'label' => 'Which to choose'])

            <div class="mt-8 grid gap-6 lg:grid-cols-2">
                @foreach ([
                    ['Choose Bilis when', [
                        'your log bill grows faster than your traffic, and you sample or drop logs to keep it down;',
                        'your logs carry data that should not leave your infrastructure;',
                        'you want a coding agent to read production telemetry that you store yourself;',
                        'you already send OpenTelemetry, or are about to.',
                    ]],
                    ['Stay on Datadog when', [
                        'you need on-call schedules, escalation, or dashboards that mix logs, traces and metrics;',
                        'you use its other products — real-user monitoring, browser tests, security;',
                        'you run a large fleet that needs replication and horizontal scale;',
                        'nobody on the team wants to operate a server.',
                    ]],
                ] as [$heading, $points])
                    <div class="rounded-xl border border-border bg-background p-6">
                        <h2 class="text-lg font-semibold tracking-tight">{{ $heading }}</h2>
                        <ul class="mt-4 grid gap-2 text-sm leading-relaxed text-muted-foreground">
                            @foreach ($points as $point)
                                <li class="flex gap-3"><span class="font-mono text-foreground/45" aria-hidden="true">&rarr;</span><span>{{ $point }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 02 — Side by side --}}
    <section>
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '02', 'label' => 'Side by side'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">What each one is</h2>

            <div class="mt-8 overflow-x-auto rounded-xl border border-border">
                <table class="w-full min-w-[40rem] text-sm">
                    <thead class="border-b border-border bg-card text-left">
                        <tr>
                            <th class="w-44 px-4 py-3 font-medium text-muted-foreground"><span class="sr-only">Aspect</span></th>
                            <th class="px-4 py-3 font-semibold">Bilis</th>
                            <th class="px-4 py-3 font-semibold">Datadog</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($rows as [$aspect, $bilis, $datadog])
                            <tr class="align-top">
                                <th scope="row" class="px-4 py-3 text-left font-medium">{{ $aspect }}</th>
                                <td class="px-4 py-3 leading-relaxed text-muted-foreground">{{ $bilis }}</td>
                                <td class="px-4 py-3 leading-relaxed text-muted-foreground">{{ $datadog }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- 03 — Cost --}}
    <section class="border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '03', 'label' => 'What logs cost'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">The same logs, priced two ways</h2>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                At Datadog's published list price for Log Management — ${{ number_format($examples[0]->ingestPricePerGb, 2) }}
                per ingested GB and ${{ number_format($examples[0]->indexPricePerMillion, 2) }} per million events indexed
                for {{ $examples[0]->retentionDays }} days, billed annually, as checked on {{ $checkedOn }} — against the disk the
                same retention takes self-hosted. {{ $examples[0]->averageEventBytes }}-byte events; negotiated discounts and
                other retention periods change the Datadog column.
            </p>

            <div class="mt-8 overflow-x-auto rounded-xl border border-border bg-background">
                <table class="w-full min-w-[36rem] text-sm">
                    <thead class="border-b border-border text-left text-xs text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">Volume</th>
                            <th class="px-4 py-3 font-medium">Ingested a month</th>
                            <th class="px-4 py-3 text-right font-medium">Datadog logs, a month</th>
                            <th class="px-4 py-3 text-right font-medium">Bilis, disk for {{ $examples[0]->retentionDays }} days</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border font-mono">
                        @foreach ($examples as $example)
                            <tr>
                                <td class="px-4 py-3">
                                    <a href="{{ route('tools.log-cost', $example->toQuery()) }}"
                                       class="underline underline-offset-4">{{ number_format($example->eventsPerSecond) }} events/s</a>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">{{ $gigabytes($example->gigabytesPerMonth()) }}</td>
                                <td class="px-4 py-3 text-right"
                                    data-test="datadog-cost">{{ $money($example->costPerMonth()) }}</td>
                                <td class="px-4 py-3 text-right text-muted-foreground">{{ $gigabytes($example->diskGigabytes()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="mt-4 text-sm text-muted-foreground">
                Self-hosted cost is the server, not the gigabytes. The disk column is arithmetic: raw volume
                divided by {{ $examples[0]->compressionRatio + 0 }}, or {{ $bytesOnDisk }} bytes a line. Our own sizing guide is
                more cautious at 80–120 bytes a line, so budget about twice this column until you have measured.
                <a href="{{ route('tools.log-cost') }}"
                   class="text-foreground underline underline-offset-4">Run your own numbers &rarr;</a>
            </p>
        </div>
    </section>

    {{-- 04 — What Bilis does not do --}}
    <section>
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '04', 'label' => 'Honest limits'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">What you give up</h2>

            <ul class="mt-8 divide-y divide-border border-y border-border">
                @foreach ([
                    'No on-call or escalation' => 'Alerts go to email, Slack or a webhook. Rotas, escalation and acknowledgements need an on-call tool.',
                    'One node' => 'No replication and no cluster. Back the data up to object storage from day one.',
                    'One retention period' => "{$retentionDays} days by default for logs, spans and metrics, table-wide rather than per project.",
                    'Token search' => 'Whole words, phrases and * wildcards, case-insensitive, over the log body — no regular expressions.',
                    'OTLP over HTTP only' => 'gRPC senders go through an OpenTelemetry Collector, which bridges that hop.',
                ] as $title => $body)
                    <li class="grid gap-1 py-4 sm:grid-cols-[15rem_1fr] sm:gap-6">
                        <span class="text-sm font-medium">{{ $title }}</span>
                        <span class="text-sm leading-relaxed text-muted-foreground">{{ $body }}</span>
                    </li>
                @endforeach
            </ul>

            <p class="mt-6 text-sm text-muted-foreground">
                <a href="{{ route('docs.show', ['section' => 'reference', 'page' => 'limits-and-behavior']) }}"
                   class="underline underline-offset-2 hover:text-foreground">Limits and behavior, in full &rarr;</a>
            </p>
        </div>
    </section>

    {{-- 05 — Moving over --}}
    <section class="border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '05', 'label' => 'Trying it'])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">Run both before you move anything</h2>

            <ol class="mt-8 grid gap-6 sm:grid-cols-3">
                @foreach ([
                    ['Get an endpoint', 'Self-host Bilis on one server, or start on the hosted Free plan. Self-hosting has no plan at all and stays free.'],
                    ['Fan out', 'Add Bilis as a second exporter in your OpenTelemetry Collector. Datadog keeps receiving everything it did.'],
                    ['Compare on real traffic', 'Search the same incident in both, connect your coding agent over MCP, and decide with your own data.'],
                ] as $index => [$title, $body])
                    <li class="rounded-xl border border-border bg-background p-6">
                        <span class="font-mono text-xs text-muted-foreground">0{{ $index + 1 }}</span>
                        <h3 class="mt-2 text-sm font-semibold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('register') }}"
                   class="rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                    Start free
                </a>
                <a href="{{ route('docs.show', ['section' => 'ingestion', 'page' => 'endpoints']) }}"
                   class="rounded-md border border-border px-5 py-2.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground">
                    OTLP endpoints
                </a>
                <a href="{{ route('features.mcp') }}"
                   class="rounded-md border border-border px-5 py-2.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground">
                    The MCP server
                </a>
            </div>
        </div>
    </section>

    {{-- 06 — Questions --}}
    <div id="questions"
         class="mx-auto max-w-content scroll-mt-20 px-6 py-16 sm:py-20">
        @include('marketing.partials.section-label', ['number' => '06', 'label' => 'Questions'])

        <x-public.faq :entries="$faq"
                      heading="Questions about Bilis and Datadog"
                      class="mt-4" />

        <p class="mt-8 max-w-2xl text-xs leading-relaxed text-muted-foreground">
            Datadog is a trademark of Datadog, Inc. This comparison is ours, made from Datadog's public pages as
            read on {{ $checkedOn }}; if something here is out of date, <a href="{{ route('contact.show') }}"
            class="underline underline-offset-2 hover:text-foreground">tell us</a> and we will fix it.
        </p>
    </div>
</x-layouts.marketing>
