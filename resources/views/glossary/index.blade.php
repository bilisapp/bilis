@php
    /** @var array<int, \App\Services\Glossary\GlossaryEntry> $entries */
@endphp

<x-layouts.marketing :title="__('public/glossary.index_title')"
                     :description="__('public/glossary.index_description')"
                     current="glossary">
    <x-public.json-ld :nodes="$nodes" />

    <section class="mx-auto max-w-content px-6 pt-16 pb-12 sm:pt-20">
        <nav aria-label="{{ __('public/glossary.breadcrumb_label') }}">
            <ol class="eyebrow flex flex-wrap items-center gap-2">
                <li>
                    <a {{ public_href('home') }}
                       class="transition-colors hover:text-foreground">{{ __('public/glossary.home') }}</a>
                </li>
                <li aria-hidden="true">/</li>
                <li class="text-foreground">{{ __('public/glossary.name') }}</li>
            </ol>
        </nav>

        <h1 class="mt-4 max-w-3xl text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">{{ __('public/glossary.index_heading') }}</h1>

        <p class="mt-5 max-w-2xl text-sm leading-relaxed text-muted-foreground sm:text-base">{{ __('public/glossary.index_intro') }}</p>
    </section>

    <section class="border-t border-border bg-card"
             aria-labelledby="terms">
        <div class="mx-auto max-w-content px-6 py-12 sm:py-16">
            <h2 id="terms"
                class="sr-only">{{ __('public/glossary.index_list') }}</h2>

            <ul class="divide-y divide-border border-y border-border">
                @foreach ($entries as $entry)
                    <li class="group relative py-6">
                        <h3 class="text-lg font-semibold tracking-tight">
                            <a href="{{ $entry->url() }}"
                               class="transition-colors after:absolute after:inset-0 group-hover:text-muted-foreground">{{ $entry->term }}</a>
                        </h3>
                        <p class="mt-2 max-w-3xl text-sm leading-relaxed text-muted-foreground">{{ $entry->description }}</p>
                    </li>
                @endforeach
            </ul>

            <p class="mt-10 max-w-2xl text-sm leading-relaxed text-muted-foreground [&_a]:text-foreground [&_a]:underline [&_a]:underline-offset-4">
                {{ public_html(__('public/glossary.index_tools', [
                    'levels' => route('tools.log-levels'),
                    'traceparent' => route('tools.traceparent'),
                    'timestamp' => route('tools.timestamp'),
                ])) }}
            </p>
        </div>
    </section>
</x-layouts.marketing>
