@php
    /** @var \App\Services\Glossary\GlossaryEntry $entry */
    /** @var array<int, \App\Services\Glossary\GlossaryEntry> $related */
    /** @var list<array{kind: string, name: string, url: string, hreflang: string|null}> $resources */
@endphp

<x-layouts.marketing :title="$entry->title"
                     :description="$entry->description"
                     current="glossary">
    <x-public.json-ld :nodes="$nodes" />

    <article class="mx-auto max-w-3xl px-6 pt-16 pb-16 sm:pt-20">
        {{-- The last crumb is plain text: the page has one `aria-current`, and the header owns it. --}}
        <nav aria-label="{{ __('public/glossary.breadcrumb_label') }}">
            <ol class="eyebrow flex flex-wrap items-center gap-2">
                <li>
                    <a {{ public_href('home') }}
                       class="transition-colors hover:text-foreground">{{ __('public/glossary.home') }}</a>
                </li>
                <li aria-hidden="true">/</li>
                <li>
                    <a {{ public_href('glossary.index') }}
                       class="transition-colors hover:text-foreground">{{ __('public/glossary.name') }}</a>
                </li>
                <li aria-hidden="true">/</li>
                <li class="text-foreground">{{ $entry->term }}</li>
            </ol>
        </nav>

        <h1 class="mt-4 text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-4xl">{{ $entry->title }}</h1>

        <p class="mt-6 text-lead"
           data-test="definition"><strong class="font-semibold">{{ $entry->answer }}</strong></p>

        @if ($entry->updated)
            <p class="mt-4 text-caption text-muted-foreground">
                <time datetime="{{ $entry->updated->toDateString() }}">{{ __('public/glossary.updated', ['date' => $entry->updated->isoFormat('LL')]) }}</time>
            </p>
        @endif

        <div class="docs-prose mt-10">
            {!! $rendered->html !!}
        </div>

        <x-public.faq :entries="$entry->faq"
                      :heading="__('public/glossary.faq_heading')"
                      class="mt-16" />

        @if ($related !== [])
            <section class="mt-16"
                     aria-labelledby="related-terms">
                <h2 id="related-terms"
                    class="text-xl font-semibold tracking-tight">{{ __('public/glossary.related_heading') }}</h2>

                <ul class="mt-6 divide-y divide-border border-y border-border">
                    @foreach ($related as $term)
                        <li class="group relative py-4">
                            <a href="{{ $term->url() }}"
                               class="text-sm font-medium transition-colors after:absolute after:inset-0 group-hover:text-muted-foreground">{{ $term->term }}</a>
                            <p class="mt-1 text-sm leading-relaxed text-muted-foreground">{{ $term->description }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($resources !== [])
            <section class="mt-16"
                     aria-labelledby="related-resources">
                <h2 id="related-resources"
                    class="text-xl font-semibold tracking-tight">{{ __('public/glossary.resources_heading') }}</h2>

                <ul class="mt-6 divide-y divide-border border-y border-border">
                    @foreach ($resources as $resource)
                        <li class="group relative flex items-baseline justify-between gap-4 py-4">
                            <a href="{{ $resource['url'] }}"
                               @if ($resource['hreflang']) hreflang="{{ $resource['hreflang'] }}" @endif
                               class="text-sm font-medium transition-colors after:absolute after:inset-0 group-hover:text-muted-foreground">{{ $resource['name'] }}</a>
                            <span class="eyebrow shrink-0">{{ __('public/glossary.kind_'.$resource['kind']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <p class="mt-10 text-sm">
            <a {{ public_href('glossary.index') }}
               class="text-foreground underline underline-offset-4">{{ __('public/glossary.all_terms') }}</a>
        </p>
    </article>
</x-layouts.marketing>
