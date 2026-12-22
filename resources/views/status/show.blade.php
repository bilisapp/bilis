{{-- A customer's public status page (specs/status-pages.md).

     It is the customer's page, not a Bilis one, so it does not wear the public
     chrome: no Bilis header, footer, social card, analytics or icon. Every
     absolute link comes from `StatusPage::publicUrl()`, never from the request,
     because the page may one day be answered on another host. --}}
@use(Carbon\CarbonImmutable)
@php
    $at = fn (string $iso, string $format): string => CarbonImmutable::parse($iso)->utc()->format($format);
    $title = $page->name.' status';
    $barClass = [
        'none' => 'bg-muted',
        'ok' => 'bg-muted-foreground/35',
        'warn' => 'bg-severity-warn',
        'error' => 'bg-severity-error',
    ];
    $row = 'grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-6 md:grid-cols-[11.875rem_minmax(0,1fr)_5.25rem]';
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $report['headline'] }} · {{ $title }}</title>
        <meta name="description" content="{{ $report['lead'] }}">
        <link rel="canonical" href="{{ $page->publicUrl() }}">
        @if ($preview)
            <meta name="robots" content="noindex, nofollow">
        @endif
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $report['headline'] }}">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ $page->publicUrl() }}">
        {{-- People leave this page open during an outage. --}}
        <meta http-equiv="refresh" content="60">
        <link rel="icon" href="data:,">
        <link rel="alternate" type="application/atom+xml" title="{{ $title }}" href="{{ $page->publicUrl('feed.xml') }}">
        <script nonce="{{ $cspNonce ?? '' }}">
            if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            }
        </script>
        {{-- `--background` in each mode, painted before the stylesheet lands. --}}
        <style nonce="{{ $cspNonce ?? '' }}">
            html { background-color: hsl(225 20% 97%); }
            html.dark { background-color: hsl(225 14% 8%); }
        </style>
        @fonts(['geist', 'geist-mono'])
        @vite('resources/css/app.css')
    </head>
    <body class="min-h-dvh bg-background font-sans text-foreground antialiased">
        <div class="mx-auto flex min-h-dvh max-w-[62.5rem] flex-col px-5 pt-6 pb-7 md:pt-8">
            <header class="flex items-center justify-between gap-6">
                <p class="min-w-0 truncate text-[1.0625rem] font-semibold tracking-tight">{{ $title }}</p>
                <nav class="flex shrink-0 gap-6 text-sm text-muted-foreground" aria-label="Page links">
                    <a class="hover:text-foreground" href="{{ $page->publicUrl('feed.xml') }}">Atom feed</a>
                    @if ($page->homepage_url)
                        <a class="hidden hover:text-foreground sm:inline" href="{{ $page->homepage_url }}">{{ parse_url($page->homepage_url, PHP_URL_HOST) ?: 'Website' }}</a>
                    @endif
                </nav>
            </header>

            <main>
                <h1 class="mt-12 text-[2.5rem] leading-[1.1] font-medium tracking-[-0.045em] text-balance wrap-anywhere md:mt-22 md:text-[5rem] md:leading-[1.05]"
                    data-test="status-headline">{{ $report['headline'] }}</h1>
                <p class="mt-4 text-base leading-relaxed text-muted-foreground md:text-xl">{{ $report['lead'] }}</p>

                @foreach ($report['traces'] as $trace)
                    <figure class="mt-9" data-test="status-trace">
                        @if ($trace['name'] !== null && count($report['traces']) > 1)
                            <figcaption class="mb-3 flex justify-between gap-4 text-sm font-medium">
                                <span class="truncate">{{ $trace['name'] }}</span>
                                <span class="shrink-0 text-severity-error">Down for {{ $trace['downFor'] }}</span>
                            </figcaption>
                        @endif
                        {{-- One slot per run; a slot inside an outage is empty and its ground is red. --}}
                        <div class="relative flex h-36 items-stretch md:h-53"
                             role="img"
                             aria-label="{{ $trace['downFor'] !== null
                                 ? 'Response times since '.$trace['from'].' UTC. '.$trace['name'].' has not answered for '.$trace['downFor'].'.'
                                 : 'Response times since '.$trace['from'].' UTC.' }}">
                            @foreach ($trace['lines'] as $line)
                                <span @class([
                                    'flex flex-1 items-end border-b',
                                    'border-foreground' => ! $line['down'],
                                    'border-b-3 border-severity-error' => $line['down'],
                                ])>@if ($line['height'] > 0)<i class="block w-[40%] min-w-px bg-foreground" style="height:{{ $line['height'] }}%"></i>@endif</span>
                            @endforeach
                            @if ($trace['downAt'] !== null && count($report['traces']) === 1)
                                <span class="absolute bottom-4 hidden pl-4 text-[0.9375rem] leading-[1.375rem] font-medium text-severity-error md:block" style="left:{{ $trace['downAt']['left'] }}%">Down for<br>{{ $trace['downFor'] }}</span>
                            @endif
                        </div>
                        <div class="relative mt-2.5 flex justify-between gap-4 text-[0.8125rem] leading-[1.125rem] text-muted-foreground">
                            <span>{{ $trace['from'] }}</span>
                            @if ($trace['downAt'] !== null)
                                <span class="absolute text-severity-error" style="left:{{ $trace['downAt']['left'] }}%">{{ $trace['downAt']['label'] }}</span>
                            @elseif ($trace['downFor'] === null)
                                <span class="text-center">Each line is {{ $trace['minutes'] === 1 ? 'one minute' : $trace['minutes'].' minutes' }} of checks. Taller is slower.</span>
                            @endif
                            <span>Now</span>
                        </div>
                    </figure>
                @endforeach

                @foreach ($report['ongoing'] as $outage)
                    @continue($outage['updates'] === [])
                    <section class="mt-14 md:mt-16" aria-label="{{ $outage['title'] }}" data-test="status-ongoing">
                        @if (count($report['ongoing']) > 1)
                            <h2 class="mb-4 text-lg font-semibold tracking-tight">{{ $outage['title'] }}</h2>
                        @endif
                        @foreach ($outage['updates'] as $update)
                            <article @class(['grid gap-x-6 gap-y-3 md:grid-cols-[11.875rem_minmax(0,1fr)]', 'mt-8' => ! $loop->first])>
                                <p class="text-[0.9375rem] leading-[1.375rem] text-muted-foreground">
                                    @if ($update['author'])
                                        <span class="font-semibold text-foreground md:block">{{ $update['author'] }}</span>
                                    @endif
                                    <time datetime="{{ $update['at'] }}">{{ $at($update['at'], 'j M, H:i') }}</time>
                                </p>
                                <p @class([
                                    'whitespace-pre-line wrap-anywhere',
                                    'text-[1.375rem] leading-8 tracking-[-0.02em] md:text-[1.75rem] md:leading-[2.375rem]' => $loop->first,
                                    'text-[0.9375rem] leading-relaxed text-muted-foreground' => ! $loop->first,
                                ])>{{ $update['body'] }}</p>
                            </article>
                        @endforeach
                    </section>
                @endforeach

                @if ($report['services'] !== [])
                    <section class="mt-14 md:mt-18" data-test="status-services">
                        <div class="{{ $row }} mb-2 text-[0.8125rem] text-muted-foreground">
                            <h2 class="text-lg font-semibold tracking-tight text-foreground">Last 90 days</h2>
                            <p class="hidden justify-between md:flex" aria-hidden="true">
                                <span>{{ CarbonImmutable::parse($report['updatedAt'])->subDays(89)->format('j M') }}</span>
                                <span>Today</span>
                            </p>
                            <span class="text-right">Uptime</span>
                        </div>
                        <ul>
                            @foreach ($report['services'] as $service)
                                <li class="{{ $row }} gap-y-2 py-3 text-[0.9375rem]">
                                    <span class="wrap-anywhere">
                                        {{ $service['name'] }}
                                        @if ($service['state'] === 'down')
                                            <span class="ml-1.5 font-medium text-severity-error">Down</span>
                                        @elseif ($service['state'] === 'unknown')
                                            <span class="ml-1.5 text-muted-foreground">Not checked</span>
                                        @endif
                                    </span>
                                    <span class="order-last col-span-2 flex h-4 gap-px md:order-none md:col-span-1 md:gap-0.5" role="img" aria-label="{{ $service['summary'] }}">
                                        @foreach ($service['bars'] as $bar)
                                            <i class="min-w-0 flex-1 rounded-[1px] {{ $barClass[$bar['level']] }}" title="{{ $bar['title'] }}"></i>
                                        @endforeach
                                    </span>
                                    <span class="text-right font-mono text-[0.8125rem] tabular-nums">{{ $service['uptime'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($report['past'] !== [])
                    <section class="mt-14 md:mt-16" data-test="status-past">
                        <h2 class="mb-3.5 text-lg font-semibold tracking-tight">Past outages</h2>
                        <ul>
                            @foreach ($report['past'] as $outage)
                                <li class="{{ $row }} items-start gap-y-1 border-t py-4.5 text-[0.9375rem] leading-[1.375rem]">
                                    <time class="text-muted-foreground" datetime="{{ $outage['startedAt'] }}">{{ $at($outage['startedAt'], 'j M, H:i') }}</time>
                                    <div class="order-last col-span-2 md:order-none md:col-span-1">
                                        <h3 class="font-semibold wrap-anywhere">{{ $outage['title'] }}</h3>
                                        @if ($outage['updates'] !== [])
                                            <p class="whitespace-pre-line text-muted-foreground wrap-anywhere">{{ $outage['updates'][0]['body'] }}</p>
                                        @endif
                                    </div>
                                    <span class="justify-self-end text-[0.8125rem] whitespace-nowrap text-muted-foreground">{{ $outage['duration'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </main>

            <footer class="mt-auto pt-16">
                <div class="flex justify-between gap-6 border-t pt-5 text-[0.8125rem] text-muted-foreground">
                    <span>Updated <time datetime="{{ $report['updatedAt'] }}">{{ $at($report['updatedAt'], 'H:i') }}</time>. All times are UTC.</span>
                    <a class="shrink-0 hover:text-foreground" href="{{ config('app.url') }}">Monitored by <span class="font-semibold text-foreground">{{ config('app.name', 'Bilis') }}</span></a>
                </div>
            </footer>
        </div>
    </body>
</html>
