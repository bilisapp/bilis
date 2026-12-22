{{-- One feature, one page: a promise with its drawing, the product itself,
     three reasons, the questions people ask, and where to go next.

     The headline, the name and the drawing come from PublicMenu, so the page
     opens with the line the menu promised. The default slot is the product
     shown; `detail` is one optional section for the thing worth explaining.
     Keep it to that: a longer explanation belongs in the docs page it links.

     <x-marketing.feature-page feature="uptime" title="…" description="…" lead="…"
                               :docs="['uptime', 'How a check is judged']" :points="[…]" :faq="[…]" :next="['alerts']"> --}}
@props([
    'feature',
    'title',
    'description',
    'lead',
    'docs',
    'points',
    'faq',
    'next',
])

@php
    use App\Services\Localization\PublicMenu;
    use App\Services\Seo\StructuredData;

    $item = PublicMenu::feature($feature);
    [$docsPage, $docsLabel] = $docs;
    [$docsSection, $docsPage] = str_contains($docsPage, '/') ? explode('/', $docsPage) : ['reference', $docsPage];
    $docsUrl = route('docs.show', ['section' => $docsSection, 'page' => $docsPage]);
    $team = auth()->user()?->currentTeam;
@endphp

<x-layouts.marketing :title="$title" :description="$description" current="feature" paper>
    <x-public.json-ld :nodes="[StructuredData::breadcrumbs([
        ['name' => config('app.name'), 'url' => StructuredData::url()],
        ['name' => 'Features', 'url' => StructuredData::url(route('features', absolute: false))],
        ['name' => $item['name'], 'url' => StructuredData::url(route($item['page'], absolute: false))],
    ])]" />

    <section class="not-dark:paper">
        <div class="mx-auto grid max-w-content items-center gap-10 px-4 py-14 sm:px-6 sm:py-20 dark:pb-0 lg:grid-cols-[1fr_26rem] lg:gap-16">
            <div>
                <x-ui.eyebrow>
                    <a href="{{ route('features') }}" class="underline-offset-4 hover:text-foreground hover:underline">Features</a>
                    <span aria-hidden="true">/</span>
                    <span class="text-foreground">{{ $item['name'] }}</span>
                </x-ui.eyebrow>
                <h1 class="mt-5 text-5xl leading-none font-semibold tracking-display text-balance sm:text-6xl">{{ $item['plate']['line'] }}</h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-muted-foreground">{{ $lead }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($team)
                        <x-ui.button size="lg" :href="route('dashboard', $team)">Open the app</x-ui.button>
                    @else
                        <x-ui.button size="lg" :href="route('register')">Start free</x-ui.button>
                    @endif
                    <x-ui.button size="lg" variant="outline" :href="$docsUrl">{{ $docsLabel }}</x-ui.button>
                </div>
            </div>
            <div class="paper rounded-lg dark:p-8" aria-hidden="true">
                <img src="{{ $item['plate']['image'] }}" alt="" fetchpriority="high" class="mx-auto max-h-80 w-auto max-w-full">
            </div>
        </div>
    </section>

    <section id="product" class="mx-auto max-w-content px-4 pt-16 sm:px-6 sm:pt-20">
        {{ $slot }}
        <p class="mt-3 text-caption text-muted-foreground">Example data.</p>
    </section>

    <section id="why" class="mx-auto grid max-w-content gap-x-14 gap-y-10 px-4 py-16 sm:px-6 sm:py-20 md:grid-cols-3">
        @foreach ($points as $heading => $body)
            <div class="border-t border-border pt-5">
                <h2 class="text-xl font-semibold tracking-tight text-balance">{{ $heading }}</h2>
                <p class="mt-3 text-sm leading-relaxed text-muted-foreground">{{ $body }}</p>
            </div>
        @endforeach
    </section>

    @isset($detail)
        <section id="detail" class="border-y border-border bg-card">
            <div class="mx-auto grid max-w-content gap-10 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[1fr_38.5rem] lg:gap-16">
                <div>
                    <h2 class="text-3xl leading-tight font-semibold tracking-tight text-balance">{{ $detail->attributes->get('heading') }}</h2>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-muted-foreground">{{ $detail->attributes->get('lead') }}</p>
                    <a href="{{ $docsUrl }}" class="mt-5 inline-block text-sm font-medium underline underline-offset-4">{{ $docsLabel }}</a>
                </div>
                <div class="min-w-0">{{ $detail }}</div>
            </div>
        </section>
    @endisset

    <x-public.faq :entries="$faq"
                  :heading="'Questions about '.($feature === 'autofix' ? $item['name'] : lcfirst($item['name']))"
                  :class="'mx-auto max-w-content px-4 pb-16 sm:px-6 sm:pb-20'.(isset($detail) ? ' pt-16 sm:pt-20' : '')" />

    <nav class="mx-auto max-w-content px-4 pb-20 sm:px-6" aria-label="Related features">
        <p class="text-xl font-semibold tracking-tight">Works well with</p>
        <ul class="mt-5 grid gap-x-14 sm:grid-cols-3">
            @foreach ($next as $key)
                @php($related = PublicMenu::feature($key))
                <li class="border-t border-border">
                    <a href="{{ route($related['page']) }}" class="group block py-4 text-sm text-muted-foreground">
                        <span class="block font-semibold text-foreground underline-offset-4 group-hover:underline">{{ $related['name'] }}</span>
                        {{ $related['detail'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <x-marketing.start-band />
</x-layouts.marketing>
