@inject('limits', 'App\Services\Plans\PlanLimits')
@inject('pages', 'App\Services\Localization\PublicPages')

@php
    $t = fn (string $key, array $replace = []): string => __("public/home.{$key}", $replace);
    $number = fn (int $value): string => (string) \Illuminate\Support\Number::format($value, locale: app()->getLocale());
    $m = fn (string $key): string => __("public/chrome.menu.{$key}");

    $allowances = [
        'events' => $number($limits->eventsPerDay()),
        'points' => $number($limits->metricPointsPerDay()),
        'days' => $number($limits->retentionDays()),
    ];

    $faq = array_values(__('public/home.faq.entries', $allowances));

    /*
     * Every Better Stack fact below was read on this day, on
     * betterstack.com/pricing, /enterprise, /ai-sre and its MCP docs. Move it
     * only after reading them again.
     */
    $checkedOn = \Illuminate\Support\Carbon::parse('2026-12-22')
        ->locale(app()->getLocale() === 'en' ? 'en_GB' : app()->getLocale())
        ->isoFormat('LL');
    $price = '$29';

    $quickstart = ['section' => 'getting-started', 'page' => 'quickstart'];
    $team = auth()->user()?->currentTeam;

    /* Errors per interval around the merge, as a share of the tallest. */
    $errors = [0, 0, 22, 63, 92, 81, 100, 75, 34];
@endphp

<x-layouts.marketing :description="$t('description')" paper>
    <x-public.json-ld :nodes="[\App\Services\Seo\StructuredData::software($t('faq.entries.what.a'))]" />

    {{-- Hero: the promise, then the mark drawn life-size. The fish's three
         stripes are the three signals, which is what the labels say. --}}
    <section data-hero class="overflow-hidden not-dark:paper">
        <div class="mx-auto max-w-content px-4 pt-14 sm:px-6 sm:pt-20">
            <h1 class="text-5xl leading-none font-semibold tracking-display sm:text-6xl lg:text-hero">
                <span class="block text-balance">{{ $t('hero.title_agent') }}</span>
                <span class="block text-balance">{{ $t('hero.title_server') }}</span>
            </h1>
            <div class="mt-8 flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <p class="max-w-xl text-lg leading-relaxed text-muted-foreground">{{ $t('hero.lead') }}</p>
                <div class="flex flex-wrap gap-3">
                    <x-ui.button size="lg" href="#own">{{ $t('actions.run_yourself') }}</x-ui.button>
                    @if ($team)
                        <x-ui.button size="lg" variant="outline" :href="route('dashboard', $team)">{{ $t('actions.open_app') }}</x-ui.button>
                    @else
                        <x-ui.button size="lg" variant="outline" :href="route('register')">{{ $t('actions.start_hosted') }}</x-ui.button>
                    @endif
                </div>
            </div>
        </div>

        {{-- The stripes run off the left edge at any width: past 1440px a
             four-pixel slice of the drawing is stretched to fill the rest. --}}
        <div class="relative mt-12 pb-10 lg:mt-10" aria-hidden="true">
            <div class="relative mx-auto max-w-[90rem]">
                <img src="/plates/stripes.webp"
                     alt=""
                     width="4"
                     height="241"
                     class="absolute top-0 right-full h-full w-[50vw] max-w-none">
                <img src="/plates/anchovy.webp"
                     alt=""
                     width="1221"
                     height="241"
                     fetchpriority="high"
                     class="-ml-[75%] block h-auto w-[175%] max-w-none sm:ml-0 sm:w-full">
                <div class="absolute inset-0 hidden text-sm font-medium lg:block">
                    <div class="relative mx-auto h-full max-w-content">
                        <span class="absolute top-[33.4%] left-6 -translate-y-1/2 text-mark-navy">{{ $m('items.logs.name') }}</span>
                        <span class="absolute top-[50.2%] left-6 -translate-y-1/2 text-mark-navy">{{ $m('items.traces.name') }}</span>
                        <span class="absolute top-[67.4%] left-6 -translate-y-1/2 text-white">{{ $m('items.metrics.name') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- One outage from the first message to the last check. --}}
    <section id="evening" data-marketing-section class="mx-auto max-w-content scroll-mt-16 px-4 py-20 sm:px-6 sm:py-section">
        <h2 class="text-4xl leading-[1.08] font-semibold tracking-display text-balance sm:text-headline">{{ $t('story.title') }}</h2>
        <p class="mt-4 text-sm text-muted-foreground">{{ $t('story.lead') }}</p>

        <ol class="mt-12">
            @foreach (['hear' => '20:12', 'ask' => '20:14', 'merge' => '20:31', 'check' => '23:00'] as $step => $time)
                <li class="grid gap-x-8 gap-y-6 border-t border-border py-10 lg:grid-cols-[6rem_1fr_36.75rem]">
                    <time class="text-lead leading-8 font-medium text-muted-foreground tabular-nums">{{ $time }}</time>
                    <div>
                        <h3 class="text-2xl leading-8 font-semibold tracking-tight text-balance">{{ $t("story.{$step}.title") }}</h3>
                        <p class="mt-3 max-w-md text-sm leading-relaxed text-muted-foreground">{{ $t("story.{$step}.body") }}</p>
                    </div>

                    @switch($step)
                        @case('hear')
                            <div class="paper flex flex-col gap-6 rounded-lg p-8 sm:flex-row sm:items-center">
                                <img src="/plates/terns.webp" alt="" width="640" height="252" loading="lazy" class="h-auto w-full sm:w-72">
                                <div>
                                    <p class="text-xl font-semibold tracking-tight">{{ $t('story.hear.down') }}</p>
                                    <p class="mt-1 text-sm text-muted-foreground">{{ $t('story.hear.detail') }}</p>
                                </div>
                            </div>
                            @break

                        @case('ask')
                            <div class="flex flex-col gap-4 rounded-lg bg-card p-6 ring-1 ring-border">
                                <p class="rounded-md bg-accent px-4 py-3 text-sm font-medium">{{ $t('story.ask.question') }}</p>
                                @foreach (['error-summary' => 'errors', 'get-trace' => 'trace'] as $tool => $result)
                                    <div class="flex gap-3">
                                        <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-mark-teal" aria-hidden="true"></span>
                                        <p class="text-sm text-muted-foreground">
                                            <code class="block font-mono text-caption text-foreground">bilis {{ $tool }}</code>
                                            {{ $t("story.ask.{$result}") }}
                                        </p>
                                    </div>
                                @endforeach
                                <p class="text-sm leading-relaxed">{!! $t('story.ask.answer', ['code' => 'font-mono text-caption']) !!}</p>
                            </div>
                            @break

                        @case('merge')
                            <div class="overflow-hidden rounded-lg bg-card ring-1 ring-border">
                                <div class="border-b border-border px-6 py-4">
                                    <p class="text-lead font-semibold">{{ $t('story.merge.pull') }}</p>
                                    <p class="text-sm text-muted-foreground">{{ $t('story.merge.by') }}</p>
                                </div>
                                <pre class="overflow-x-auto py-4 font-mono text-caption leading-6"><code class="block w-max min-w-full"><span class="block px-6">  const db = await pool.connect();</span><span class="block bg-severity-error/10 px-6">- await exportOrder(db, order);</span><span class="block bg-mark-teal/15 px-6">+ try { await exportOrder(db, order); }</span><span class="block bg-mark-teal/15 px-6">+ finally { db.release(); }</span></code></pre>
                            </div>
                            @break

                        @case('check')
                            <div class="rounded-lg bg-card p-6 ring-1 ring-border">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                                    <p class="text-lead font-semibold">{{ $t('story.check.result') }}</p>
                                    <p class="text-sm text-muted-foreground">{{ $t('story.check.since') }}</p>
                                </div>
                                <div class="mt-6 flex h-32 border-b border-border" role="img" aria-label="{{ $t('story.check.chart') }}">
                                    <div class="flex w-3/8 items-end gap-1 pr-1">
                                        @foreach ($errors as $share)
                                            <span class="flex-1 rounded-t-xs bg-severity-error" style="height: {{ $share }}%"></span>
                                        @endforeach
                                    </div>
                                    <p class="border-l border-foreground pl-3 text-caption font-medium">{{ $t('story.check.merged') }}</p>
                                </div>
                            </div>
                            @break
                    @endswitch
                </li>
            @endforeach
        </ol>
    </section>

    {{-- `dark` flips every token inside, so the band is ink on either ground. --}}
    <section id="own" data-marketing-section class="dark scroll-mt-16 border-y border-border bg-background text-foreground">
        <div class="mx-auto grid max-w-content gap-12 px-4 py-20 sm:px-6 sm:py-section lg:grid-cols-[1fr_38.5rem] lg:gap-16">
            <div>
                <h2 class="text-4xl leading-[1.08] font-semibold tracking-display text-balance sm:text-headline">{{ $t('own.title') }}</h2>
                <p class="mt-5 max-w-md text-sm leading-relaxed text-muted-foreground">{{ $t('own.lead') }}</p>
                <a {{ public_href('docs.show', $quickstart) }}
                   class="mt-5 inline-block text-sm font-medium underline underline-offset-4">{{ $t('own.quickstart') }}</a>
            </div>
            <div class="min-w-0">
                <div class="rounded-lg bg-card ring-1 ring-border">
                    <div class="flex h-11 items-center justify-between border-b border-border pr-3 pl-5 text-caption text-muted-foreground">
                        {{ $t('own.terminal') }}
                        <button type="button"
                                data-copy="own-commands"
                                hidden
                                class="rounded-md px-2 py-1 font-medium transition-colors hover:bg-accent hover:text-foreground">
                            <span data-copy-idle>{{ $t('actions.copy') }}</span>
                            <span data-copy-done hidden>{{ $t('actions.copied') }}</span>
                        </button>
                    </div>
                    <pre class="overflow-x-auto px-5 py-4 font-mono text-caption leading-6"><code id="own-commands">git clone https://github.com/bilisapp/bilis && cd bilis
echo "APP_KEY=base64:$(openssl rand -base64 32)" >> .env
docker compose up -d</code></pre>
                </div>
                <ul class="mt-8 border-t border-border">
                    @foreach (['bill', 'people', 'leave'] as $point)
                        <li class="border-b border-border py-4 text-sm text-muted-foreground">
                            <strong class="font-semibold text-foreground">{{ $t("own.points.{$point}.title") }}</strong>
                            {{ $t("own.points.{$point}.body") }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section id="included" data-marketing-section class="mx-auto max-w-content scroll-mt-16 px-4 py-20 sm:px-6 sm:py-section">
        <h2 class="text-4xl leading-[1.08] font-semibold tracking-display text-balance sm:text-headline">{{ $t('included.title') }}</h2>
        <div class="mt-12 grid gap-x-14 gap-y-12 md:grid-cols-3">
            @foreach (\App\Services\Localization\PublicMenu::features() as $group => $items)
                <div>
                    <h3 class="pb-4 text-xl font-semibold tracking-tight">{{ $m($group) }}</h3>
                    <ul>
                        @foreach ($items as $item)
                            <li class="border-t border-border">
                                <a {{ public_href($item['page'], $item['params'], $item['fragment']) }}
                                   class="group block py-4 text-sm text-muted-foreground">
                                    <span class="block font-semibold text-foreground underline-offset-4 group-hover:underline">{{ $item['name'] }}</span>
                                    {{ $item['detail'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    <section id="compare" data-marketing-section class="scroll-mt-16 not-dark:paper dark:border-t dark:border-border dark:bg-card">
        <div class="mx-auto max-w-content px-4 py-20 sm:px-6 sm:py-section">
            <h2 class="text-4xl leading-[1.08] font-semibold tracking-display text-balance sm:text-headline">{{ $t('compare.title') }}</h2>
            <p class="mt-5 max-w-2xl text-lead text-muted-foreground">{{ $t('compare.lead') }}</p>

            {{-- One table: on a small screen each row becomes its own block,
                 with the two names repeated because the header is gone. --}}
            <table class="mt-10 block w-full text-left text-sm md:table">
                <thead class="hidden md:table-header-group">
                    <tr class="border-b border-border">
                        <th scope="col" class="w-[26%] py-4 pr-6"><span class="sr-only">{{ $t('compare.aspect') }}</span></th>
                        <th scope="col" class="w-[38%] py-4 pr-6 font-semibold">{{ config('app.name', 'Bilis') }}</th>
                        <th scope="col" class="py-4 font-semibold">Better Stack</th>
                    </tr>
                </thead>
                <tbody class="block border-t border-border md:table-row-group md:border-t-0">
                    @foreach (['runs', 'pay', 'free', 'agent', 'calls', 'replay'] as $row)
                        @php($flag = in_array($row, ['calls', 'replay'], true))
                        <tr class="block border-b border-border py-5 align-top md:table-row md:py-0">
                            <th scope="row" class="block font-normal text-muted-foreground md:table-cell md:py-5 md:pr-6">{{ $t("compare.rows.{$row}.label") }}</th>
                            <td class="mt-3 block leading-relaxed font-medium md:table-cell md:py-5 md:pr-6">
                                <span class="font-normal text-muted-foreground md:hidden">{{ config('app.name', 'Bilis') }}: </span>{{ $flag ? $t('compare.no') : $t("compare.rows.{$row}.bilis", $allowances) }}
                            </td>
                            <td class="mt-1 block leading-relaxed md:table-cell md:py-5">
                                <span class="text-muted-foreground md:hidden">Better Stack: </span>{{ $flag ? $t('compare.yes') : $t("compare.rows.{$row}.other", ['price' => $price]) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="mt-6 max-w-3xl text-caption leading-relaxed text-muted-foreground">{{ $t('compare.note', ['date' => $checkedOn, 'price' => $price]) }}</p>
        </div>
    </section>

    <x-public.faq :entries="$faq"
                  :heading="$t('faq.heading')"
                  class="mx-auto max-w-content px-4 py-20 sm:px-6 sm:py-section" />

    <section id="start" data-marketing-section class="dark scroll-mt-16 border-t border-border bg-background text-foreground">
        <div class="mx-auto flex max-w-content flex-col gap-10 px-4 py-20 sm:px-6 sm:py-section lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="text-5xl leading-none font-semibold tracking-display sm:text-6xl lg:text-display">
                    <span class="block">{{ $t('start.title_production') }}</span>
                    <span class="block">{{ $t('start.title_keep') }}</span>
                </h2>
                <p class="mt-6 max-w-lg text-sm leading-relaxed text-muted-foreground">{{ public_html($t('start.body', ['url' => e(route('pricing')), 'link' => 'underline underline-offset-4 hover:text-foreground'])) }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <x-ui.button size="lg"
                             :href="public_route('docs.show', $quickstart)"
                             :hreflang="$pages->fallbackLanguage('docs.show', $quickstart)">{{ $t('actions.run_yourself') }}</x-ui.button>
                @if ($team)
                    <x-ui.button size="lg" variant="outline" :href="route('dashboard', $team)">{{ $t('actions.open_app') }}</x-ui.button>
                @else
                    <x-ui.button size="lg" variant="outline" :href="route('register')">{{ $t('actions.start_hosted') }}</x-ui.button>
                @endif
            </div>
        </div>
    </section>

    @push('scripts')
        {{-- The marketing bundle: here only the copy button. Still no Inertia. --}}
        @vite('resources/js/marketing/marketing.ts')
    @endpush
</x-layouts.marketing>
