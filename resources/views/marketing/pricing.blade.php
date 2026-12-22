@php
    use App\Services\Seo\StructuredData;
    use Illuminate\Support\Number;

    /** @var array<string, int> $free */
    $t = fn (string $key, array $replace = []): string => __("public/pricing.{$key}", $replace);
    $number = fn (int $value): string => (string) Number::format($value, locale: app()->getLocale());

    $facts = [
        'projects' => $free['projectsPerTeam'],
        'members' => $free['membersPerTeam'],
        'events' => $free['eventsPerDay'],
        'metric_points' => $free['metricPointsPerDay'],
        'alert_rules' => $free['alertRulesPerTeam'],
        'retention' => $free['retentionDays'],
        'requests' => $free['requestsPerMinute'],
        'features' => 1,
    ];

    /* Every number the copy may quote, already formatted. */
    $limits = [
        'projects' => $number($free['projectsPerTeam']),
        'members' => $number($free['membersPerTeam']),
        'events' => $number($free['eventsPerDay']),
        'points' => $number($free['metricPointsPerDay']),
        'rules' => $number($free['alertRulesPerTeam']),
        'days' => $number($free['retentionDays']),
        'requests' => $number($free['requestsPerMinute']),
    ];

    $faq = array_values(__('public/pricing.faq.entries', [
        ...$limits,
        'provider' => config('legal.hosting.provider'),
        'country' => config('legal.hosting.country'),
    ]));

    $strong = 'text-foreground';
    $link = 'underline underline-offset-2 hover:text-foreground';
@endphp

<x-layouts.marketing :title="$t('title')"
                     :description="$t('description')"
                     current="pricing">
    <x-public.json-ld :nodes="[
        StructuredData::software(__('public/home.faq.entries.what.a')),
        StructuredData::breadcrumbs([
            ['name' => config('app.name'), 'url' => StructuredData::canonical(public_route('home'))],
            ['name' => $t('title'), 'url' => StructuredData::canonical(public_route('pricing'))],
        ]),
    ]" />

    {{-- The page a visitor reads before deciding whether to sign up.

         Same grammar as /features — numbered mono labels, hairline dividers,
         alternating card bands — because a pricing page written in a
         different voice reads as if a different company wrote it. Every
         number comes from PlanLimits through $free; nothing here is a
         literal, so the page and the meters inside the app cannot disagree. --}}
    <section class="mx-auto max-w-content px-6 pt-16 pb-12 sm:pt-20">
        <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">{{ $t('hero.label') }}</p>

        <h1 class="mt-4 max-w-3xl text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
            {{ $t('hero.title') }}
        </h1>

        <p class="mt-5 max-w-2xl text-sm leading-relaxed text-muted-foreground sm:text-base">
            {{ $t('hero.lead', $limits) }}
        </p>
    </section>

    {{-- 01 — The two plans --}}
    <section id="plans"
             class="scroll-mt-20 border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '01', 'label' => $t('plans.label')])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">{{ $t('plans.title') }}</h2>

            <div class="mt-8 grid gap-6 lg:grid-cols-2">
                {{-- Free --}}
                <div class="flex flex-col rounded-xl border border-border bg-background p-6"
                     data-test="pricing-free">
                    <div class="flex items-baseline justify-between gap-3">
                        <h3 class="text-lg font-semibold tracking-tight">{{ $t('plans.free.name') }}</h3>
                        <span class="font-mono text-sm text-muted-foreground">{{ $t('plans.free.price') }}</span>
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                        {{ $t('plans.free.lead') }}
                    </p>

                    <ul class="mt-6 divide-y divide-border border-t border-border">
                        @foreach ($facts as $key => $value)
                            <li class="grid gap-1 py-4">
                                <span class="text-sm font-medium">{{ trans_choice("public/pricing.plans.free.facts.{$key}.fact", $value, ['total' => $number($value)]) }}</span>
                                <span class="text-sm leading-relaxed text-muted-foreground">{{ $t("plans.free.facts.{$key}.detail") }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <p class="mt-6 rounded-lg border border-border px-4 py-3 text-sm leading-relaxed text-muted-foreground">
                        {!! $t('plans.free.soft', ['strong' => $strong, 'percent' => $number($free['warnAtPercent'])]) !!}
                    </p>

                    <div class="mt-6">
                        @auth
                            @if ($team = auth()->user()->currentTeam)
                                <a href="{{ route('dashboard', $team) }}"
                                   class="inline-block rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                                    {{ $t('plans.free.open_dashboard') }}
                                </a>
                            @endif
                        @else
                            <a href="{{ route('register') }}"
                               class="inline-block rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                                {{ $t('plans.free.create_account') }}
                            </a>
                        @endauth
                    </div>
                </div>

                {{-- Team --}}
                <div class="flex flex-col rounded-xl border border-border bg-background p-6"
                     data-test="pricing-team">
                    <div class="flex items-baseline justify-between gap-3">
                        <h3 class="text-lg font-semibold tracking-tight">{{ $t('plans.team.name') }}</h3>
                        <span class="font-mono text-sm text-muted-foreground">{{ $t('plans.team.price') }}</span>
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                        {{ $t('plans.team.lead') }}
                    </p>

                    <ul class="mt-6 divide-y divide-border border-t border-border">
                        @foreach (__('public/pricing.plans.team.facts', $limits) as $entry)
                            <li class="grid gap-1 py-4">
                                <span class="text-sm font-medium">{{ $entry['fact'] }}</span>
                                <span class="text-sm leading-relaxed text-muted-foreground">{{ $entry['detail'] }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <p class="mt-6 rounded-lg border border-border px-4 py-3 text-sm leading-relaxed text-muted-foreground">
                        {!! $t('plans.team.no_list', ['strong' => $strong]) !!}
                    </p>

                    <div class="mt-6">
                        <a {{ public_href('contact.show', ['topic' => 'upgrade']) }}
                           class="inline-block rounded-md border border-border px-5 py-2.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground">
                            {{ $t('plans.team.contact') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 02 — The same limits as one table, so either column can be quoted. --}}
    <section id="compare"
             class="scroll-mt-20">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '02', 'label' => $t('compare.label')])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">{{ $t('compare.title') }}</h2>

            <div class="mt-8 overflow-x-auto rounded-xl border border-border">
                <table class="w-full min-w-xl text-sm"
                       data-test="pricing-compare">
                    <thead class="border-b border-border bg-card text-left">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium text-muted-foreground">{{ $t('compare.aspect') }}</th>
                            <th scope="col" class="px-4 py-3 font-semibold">{{ $t('compare.hosted') }}</th>
                            <th scope="col" class="px-4 py-3 font-semibold">{{ $t('compare.self_hosted') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach (__('public/pricing.compare.rows', $limits) as $row)
                            <tr class="align-top">
                                <th scope="row" class="px-4 py-3 text-left font-medium">{{ $row['aspect'] }}</th>
                                <td class="px-4 py-3 text-muted-foreground">{{ $row['hosted'] }}</td>
                                <td class="px-4 py-3 text-muted-foreground">{{ $row['self_hosted'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-muted-foreground">{{ $t('compare.note') }}</p>
        </div>
    </section>

    {{-- 03 — Self-hosting --}}
    <section id="self-hosting"
             class="scroll-mt-20 border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-16 sm:py-20">
            @include('marketing.partials.section-label', ['number' => '03', 'label' => $t('self_hosting.label')])

            <h2 class="mt-4 text-xl font-semibold tracking-tight">{{ $t('self_hosting.title') }}</h2>

            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                {!! $t('self_hosting.body', ['strong' => $strong, 'link' => $link, 'url' => e(config('bilis.github_url').'/blob/main/LICENSE.md')]) !!}
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a {{ public_href('docs.show', ['section' => 'reference', 'page' => 'limits-and-behavior']) }}
                   class="rounded-md border border-border px-5 py-2.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground">
                    {{ $t('self_hosting.limits') }}
                </a>
                <a href="{{ config('bilis.github_url') }}"
                   class="flex items-center gap-2 rounded-md border border-border px-5 py-2.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                   target="_blank"
                   rel="noopener noreferrer">
                    <x-icons.github class="size-4" />
                    {{ $t('self_hosting.source') }}
                </a>
            </div>
        </div>
    </section>

    {{-- 04 — Questions --}}
    <div id="questions"
         class="mx-auto max-w-content scroll-mt-20 px-6 py-16 sm:py-20">
        @include('marketing.partials.section-label', ['number' => '04', 'label' => $t('faq.label')])

        <x-public.faq :entries="$faq"
                      :heading="$t('faq.heading')"
                      class="mt-4" />

        <p class="mt-8 text-sm leading-relaxed text-muted-foreground">
            {{ public_html($t('faq.more', [
                'contact' => e(route('contact.show')),
                'terms' => e(route('terms')),
                'privacy' => e(route('privacy')),
                'link' => $link,
            ])) }}
        </p>
    </div>
</x-layouts.marketing>
