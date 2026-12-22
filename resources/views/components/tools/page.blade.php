{{-- The frame every free tool shares.

     The tool itself first — someone who searched for a converter wants the
     converter above the fold, not a pitch — then the explainer that makes
     the page worth ranking, its questions, the other tools, and one quiet
     line about Bilis. `answer` is a short, self-contained answer to the
     question behind the page; `intro` is the looser alternative. Structured
     data names the page a free web application so a search engine can say so
     in the result. --}}
@props([
    'route',
    'title',
    'description',
    'heading',
    'intro' => null,
    'answer' => null,
    'faq' => [],
])

@php
    use App\Services\Seo\StructuredData;
    use App\Services\Tools\ToolCatalog;

    $name = ToolCatalog::tool($route)['name'];
    $url = StructuredData::canonical(public_route($route));
    $link = 'text-foreground underline underline-offset-4';

    $nodes = [
        [
            '@type' => 'WebApplication',
            '@id' => $url.'#app',
            'name' => $heading,
            'description' => $description,
            'url' => $url,
            'applicationCategory' => 'DeveloperApplication',
            'operatingSystem' => 'Any',
            'inLanguage' => StructuredData::language(),
            'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'publisher' => ['@id' => StructuredData::organizationId()],
        ],
        StructuredData::breadcrumbs([
            ['name' => __('tools/frame.home'), 'url' => StructuredData::canonical(public_route('home'))],
            ['name' => __('tools/frame.tools'), 'url' => StructuredData::canonical(public_route('tools.index'))],
            ['name' => $name, 'url' => $url],
        ]),
    ];
@endphp

<x-layouts.marketing :title="$title"
                     :description="$description"
                     current="tools">
    <x-public.json-ld :nodes="$nodes" />

    <section class="mx-auto max-w-content px-6 pt-12 pb-8 sm:pt-16">
        <nav aria-label="{{ __('tools/frame.breadcrumb') }}">
            <ol class="flex flex-wrap items-center gap-2 text-xs font-medium text-muted-foreground">
                <li><a {{ public_href('home') }}
                       class="transition-colors hover:text-foreground">{{ __('tools/frame.home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a {{ public_href('tools.index') }}
                       class="transition-colors hover:text-foreground">{{ __('tools/frame.tools') }}</a></li>
                <li aria-hidden="true">/</li>
                <li>{{ $name }}</li>
            </ol>
        </nav>

        <h1 class="mt-4 max-w-3xl text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">{{ $heading }}</h1>

        @if ($answer ?? $intro)
            <p class="mt-4 max-w-3xl text-sm leading-relaxed text-muted-foreground sm:text-base"
               @if ($answer) data-test="tool-answer" @endif>{{ $answer ?? $intro }}</p>
        @endif
    </section>

    <section class="border-y border-border bg-card">
        <div class="mx-auto max-w-content px-6 py-10 sm:py-12">
            {{ $slot }}
        </div>
    </section>

    @isset($explainer)
        <section class="mx-auto max-w-content px-6 pt-6 pb-16 sm:pb-20">
            <div class="docs-prose max-w-3xl">
                {{ $explainer }}
            </div>
        </section>
    @endisset

    <x-public.faq :entries="$faq"
                  :heading="__('tools/frame.faq')"
                  class="mx-auto max-w-content px-6 pb-16 sm:pb-20" />

    <section class="border-t border-border">
        <div class="mx-auto max-w-content px-6 py-16">
            <h2 class="text-xl font-semibold tracking-tight">{{ __('tools/frame.more') }}</h2>

            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (ToolCatalog::except($route) as $tool)
                    <li>
                        <a {{ public_href($tool['route']) }}
                           class="block h-full rounded-xl border border-border p-5 transition-colors hover:bg-accent">
                            <span class="text-sm font-medium">{{ $tool['name'] }}</span>
                            <span class="mt-2 block text-sm leading-relaxed text-muted-foreground">{{ $tool['summary'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <p class="mt-10 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                {{ public_html(__('tools/frame.about', ['name' => e(config('app.name', 'Bilis')), 'features' => route('features'), 'docs' => route('docs.index'), 'class' => $link])) }}
            </p>
        </div>
    </section>

    @push('scripts')
        @vite('resources/js/marketing/marketing.ts')
    @endpush
</x-layouts.marketing>
