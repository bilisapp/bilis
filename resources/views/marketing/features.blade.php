{{-- The index: every feature as one drawing and one line. What a feature does
     is on its own page, so nothing here explains; it only helps you choose. --}}
@php
    use App\Services\Localization\PublicMenu;
    use App\Services\Seo\StructuredData;

    $m = fn (string $key): string => __("public/chrome.menu.{$key}");

    /* The ids this page had when it was one long page. Links to them are out there. */
    $anchors = ['logs' => 'viewer', 'metrics' => 'dashboard', 'status' => 'status-pages', 'agent' => 'mcp'];
@endphp

<x-layouts.marketing
    title="Features"
    description="Logs, traces, metrics, error tracking, alerts, uptime checks, status pages and Autofix in one app that your coding agent can read. Self-hosted or hosted."
    current="features"
    paper
>
    <x-public.json-ld :nodes="[StructuredData::software(__('public/home.faq.entries.what.a'))]" />

    <section class="not-dark:paper">
        <div class="mx-auto max-w-content px-4 py-14 sm:px-6 sm:py-20 dark:pb-0">
            <h1 class="max-w-4xl text-5xl leading-none font-semibold tracking-display text-balance sm:text-6xl">From the first sign of trouble to the fix.</h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-muted-foreground">
                {{ config('app.name', 'Bilis') }} sees what your app is doing, tells you when it breaks and helps you fix it. All in one place.
            </p>
        </div>
    </section>

    <div class="mx-auto flex max-w-content flex-col gap-16 px-4 py-16 sm:px-6 sm:py-20">
        @foreach (PublicMenu::features() as $group => $items)
            <section aria-labelledby="group-{{ $group }}">
                <h2 id="group-{{ $group }}" class="text-3xl leading-tight font-semibold tracking-tight">{{ $m($group) }}</h2>
                <ul @class([
                    'mt-6 grid gap-x-6 gap-y-10 sm:grid-cols-2',
                    'lg:grid-cols-3' => count($items) === 3,
                    'lg:grid-cols-4' => count($items) === 4,
                ])>
                    @foreach ($items as $item)
                        <li id="{{ $anchors[$item['key']] ?? $item['key'] }}" class="scroll-mt-24">
                            <a href="{{ route($item['page']) }}" class="group block rounded-lg focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none">
                                <span class="paper flex h-52 items-center justify-center rounded-lg p-6">
                                    <img src="{{ $item['plate']['image'] }}" alt="" loading="lazy" class="max-h-full w-auto max-w-full">
                                </span>
                                <span class="mt-4 block text-lead font-semibold underline-offset-4 group-hover:underline">{{ $item['name'] }}</span>
                                <span class="mt-0.5 block text-sm text-muted-foreground">{{ $item['detail'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>

    <section class="border-t border-border bg-card">
        <div class="mx-auto grid max-w-content gap-x-14 gap-y-10 px-4 py-16 sm:px-6 sm:py-20 md:grid-cols-3">
            @foreach ([
                'ingest' => ['Works with what you run', 'Send from any OpenTelemetry SDK or Collector over HTTP, from a Sentry SDK, or with a plain JSON request.', 'See every way in', ['section' => 'ingestion', 'page' => 'endpoints']],
                'projects' => ['Keys that can only write', 'Every project has its own keys. A key sends data in, and can’t read any of it back.', 'How keys work', ['section' => 'ingestion', 'page' => 'api-keys']],
                'running' => ['Yours to run', 'The software we host is the software you can run, free. Your data sits in standard OpenTelemetry tables.', 'Run it yourself', ['section' => 'getting-started', 'page' => 'quickstart']],
            ] as $id => [$heading, $body, $link, $page])
                <div id="{{ $id }}" class="scroll-mt-24">
                    <h2 class="text-xl font-semibold tracking-tight">{{ $heading }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground">{{ $body }}</p>
                    <a href="{{ route('docs.show', $page) }}" class="mt-4 inline-block text-sm font-medium underline underline-offset-4">{{ $link }}</a>
                </div>
            @endforeach
        </div>
    </section>

    <x-marketing.start-band />
</x-layouts.marketing>
