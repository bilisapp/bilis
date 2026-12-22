@php
    /** @var list<array{route: string, name: string, summary: string}> $tools */
@endphp

<x-layouts.marketing :title="__('tools/frame.index.title')"
                     :description="__('tools/frame.index.description')"
                     current="tools">
    <section class="mx-auto max-w-content px-6 pt-16 pb-12 sm:pt-20">
        <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">{{ __('tools/frame.tools') }}</p>

        <h1 class="mt-4 max-w-3xl text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">{{ __('tools/frame.index.heading') }}</h1>

        <p class="mt-5 max-w-2xl text-sm leading-relaxed text-muted-foreground sm:text-base">{{ __('tools/frame.index.intro') }}</p>
    </section>

    <section class="border-y border-border bg-card">
        <ul class="mx-auto grid max-w-content gap-6 px-6 py-16 sm:grid-cols-2 sm:py-20">
            @foreach ($tools as $tool)
                <li>
                    <a {{ public_href($tool['route']) }}
                       class="block h-full rounded-xl border border-border bg-background p-6 transition-colors hover:bg-accent">
                        <h2 class="text-lg font-semibold tracking-tight">{{ $tool['name'] }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ $tool['summary'] }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mx-auto max-w-content px-6 py-16">
        <p class="max-w-2xl text-sm leading-relaxed text-muted-foreground">
            {{ public_html(__('tools/frame.index.about', ['name' => e(config('app.name', 'Bilis')), 'features' => route('features'), 'class' => 'text-foreground underline underline-offset-4'])) }}
        </p>
    </section>
</x-layouts.marketing>
