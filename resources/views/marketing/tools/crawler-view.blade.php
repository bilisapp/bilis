@php
    use App\Services\Tools\PageFetcher;
    use App\Services\Tools\ToolText;

    /**
     * @var \App\Services\Tools\CrawlerView|null $view
     * @var bool $example
     */
    $tone = ['server' => 'text-severity-debug', 'thin' => 'text-severity-warn', 'client' => 'text-severity-error'];
@endphp

<x-tools.page route="tools.crawler-view"
              :title="__('tools/crawler-view.title')"
              :description="__('tools/crawler-view.description')"
              :heading="__('tools/crawler-view.heading')"
              :answer="__('tools/crawler-view.answer')"
              :faq="ToolText::faq('crawler-view')">
    <form method="GET"
          action="{{ public_route('tools.crawler-view') }}"
          data-tool-form="submit"
          class="grid gap-6">
        <div class="grid gap-4 sm:grid-cols-[1fr_14rem]">
            <div class="grid content-start gap-2">
                <label for="crawler-url"
                       class="text-sm font-medium">{{ __('tools/crawler-view.fields.url') }}</label>
                <input id="crawler-url"
                       name="url"
                       type="text"
                       inputmode="url"
                       autocomplete="url"
                       spellcheck="false"
                       placeholder="https://example.com/pricing"
                       value="{{ $url }}"
                       class="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-sm">
            </div>
            <div class="grid content-start gap-2">
                <label for="crawler-agent"
                       class="text-sm font-medium">{{ __('tools/crawler-view.fields.agent') }}</label>
                <select id="crawler-agent"
                        name="agent"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                    @foreach ($agents as $key => $option)
                        <option value="{{ $key }}"
                                @selected($agent === $key)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <x-tools.submit>{{ __('tools/crawler-view.submit') }}</x-tools.submit>
        </div>

        <div data-tool-result
             aria-live="polite"
             class="grid gap-6">
            @if ($error !== null)
                <p class="rounded-lg border border-border bg-background px-4 py-3 text-sm text-severity-error"
                   data-test="crawler-error">{{ $error }}</p>
            @elseif ($view !== null)
                @if ($example)
                    <div class="grid gap-1"
                         data-test="crawler-example">
                        <p class="text-sm font-medium">{{ __('tools/crawler-view.example.label') }}</p>
                        <p class="max-w-3xl text-sm leading-relaxed text-muted-foreground">{{ __('tools/crawler-view.example.note') }}</p>
                    </div>
                @endif

                <div class="rounded-xl border border-border bg-background p-5"
                     data-test="crawler-verdict-{{ $view->verdict() }}">
                    <p class="text-base font-semibold {{ $tone[$view->verdict()] }}">{{ __('tools/crawler-view.verdicts.'.$view->verdict().'.label') }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">{{ __('tools/crawler-view.verdicts.'.$view->verdict().'.note') }}</p>

                    <dl class="mt-5 grid grid-cols-2 gap-x-6 gap-y-4 text-sm sm:grid-cols-4">
                        @foreach (array_filter([
                            'status' => (string) $view->page->status,
                            'words' => ToolText::number($view->words),
                            'size' => ToolText::number($view->page->bytes / 1024, 1).' KB',
                            'time' => $example ? null : ToolText::number($view->page->elapsedMs).' ms',
                            'scripts' => __('tools/crawler-view.result.scripts_value', ['external' => $view->scripts['external'], 'inline' => $view->scripts['inline']]),
                            'links' => __('tools/crawler-view.result.links_value', ['internal' => $view->links['internal'], 'external' => $view->links['external']]),
                            'images' => $view->images['missingAlt'] > 0
                                ? __('tools/crawler-view.result.images_missing_alt', ['total' => $view->images['total'], 'missing' => $view->images['missingAlt']])
                                : (string) $view->images['total'],
                            'built_with' => $view->frameworks === [] ? '—' : implode(', ', $view->frameworks),
                        ], fn (?string $value): bool => $value !== null) as $key => $value)
                            <div>
                                <dt class="text-xs text-muted-foreground">{{ __('tools/crawler-view.result.'.$key) }}</dt>
                                <dd class="mt-1 font-mono text-sm break-words">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    @if ($view->page->redirects !== [])
                        <ol class="mt-5 grid gap-1 border-t border-border pt-4 font-mono text-xs text-muted-foreground">
                            @foreach ($view->page->redirects as $redirect)
                                <li class="break-all">{{ $redirect['status'] }} {{ $redirect['url'] }} →</li>
                            @endforeach
                            <li class="break-all text-foreground">{{ $view->page->status }} {{ $view->page->finalUrl }}</li>
                        </ol>
                    @endif
                </div>

                <div class="grid gap-2">
                    <h2 class="text-sm font-medium">{{ __('tools/crawler-view.result.search_result') }}</h2>
                    <div class="rounded-xl border border-border bg-background p-5">
                        <p class="truncate font-mono text-xs text-muted-foreground">{{ $view->page->finalUrl }}</p>
                        <p class="mt-1 text-lg leading-snug">{{ $view->title !== '' ? \Illuminate\Support\Str::limit($view->title, 65) : __('tools/crawler-view.result.no_title') }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-muted-foreground">{{ $view->description !== '' ? \Illuminate\Support\Str::limit($view->description, 160) : __('tools/crawler-view.result.no_description') }}</p>
                    </div>
                </div>

                @if ($view->findings() !== [])
                    <div class="grid gap-2">
                        <h2 class="text-sm font-medium">{{ __('tools/crawler-view.result.findings') }}</h2>
                        <ul class="grid gap-2 text-sm"
                            data-test="crawler-findings">
                            @foreach ($view->findings() as $finding)
                                <li class="flex gap-3 rounded-lg border border-border bg-background px-4 py-3">
                                    <span class="shrink-0 font-mono text-xs leading-5 uppercase {{ $finding['level'] === 'error' ? 'text-severity-error' : 'text-severity-warn' }}">{{ __('tools/crawler-view.result.'.$finding['level']) }}</span>
                                    <span>{{ $finding['text'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-2">
                    <h2 class="text-sm font-medium">{{ __('tools/crawler-view.result.head') }}</h2>
                    <dl class="grid gap-px overflow-hidden rounded-xl border border-border bg-border sm:grid-cols-2">
                        @foreach ([
                            [__('tools/crawler-view.result.title'), $view->title],
                            [__('tools/crawler-view.result.description'), $view->description],
                            [__('tools/crawler-view.result.canonical'), $view->canonical],
                            [__('tools/crawler-view.result.robots'), trim($view->robots.($view->page->robotsHeader !== '' ? ' · X-Robots-Tag: '.$view->page->robotsHeader : ''), ' ·')],
                            [__('tools/crawler-view.result.language'), $view->lang],
                            [__('tools/crawler-view.result.structured_data'), implode(', ', $view->structuredDataTypes)],
                            ['og:title', $view->ogTitle],
                            ['og:image', $view->ogImage],
                        ] as [$label, $value])
                            <div class="bg-background p-4">
                                <dt class="text-xs text-muted-foreground">{{ $label }}</dt>
                                <dd class="mt-1 font-mono text-sm break-all {{ $value === '' ? 'text-muted-foreground' : '' }}">{{ $value !== '' ? $value : __('tools/crawler-view.result.none') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                @if ($view->headings !== [])
                    <div class="grid gap-2">
                        <h2 class="text-sm font-medium">{{ __('tools/crawler-view.result.outline') }}</h2>
                        <ol class="grid gap-1 rounded-xl border border-border bg-background p-5 text-sm">
                            @foreach ($view->headings as $heading)
                                <li class="flex gap-3 {{ ['', 'pl-5', 'pl-10', 'pl-15', 'pl-20', 'pl-25'][$heading['level'] - 1] }}">
                                    <span class="shrink-0 font-mono text-xs leading-5 text-muted-foreground">h{{ $heading['level'] }}</span>
                                    <span class="{{ $heading['text'] === '' ? 'text-muted-foreground italic' : '' }}">{{ $heading['text'] !== '' ? $heading['text'] : __('tools/crawler-view.result.empty_heading') }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                <div class="grid gap-2">
                    <h2 class="text-sm font-medium">{{ __('tools/crawler-view.result.text') }}</h2>
                    <div class="max-h-[36rem] overflow-y-auto rounded-xl border border-border bg-background p-5"
                         data-test="crawler-text">
                        @forelse ($view->blocks as $block)
                            @if (str_starts_with($block['tag'], 'h') && strlen($block['tag']) === 2)
                                <p class="mt-4 font-semibold first:mt-0"><span class="mr-2 font-mono text-xs font-normal text-muted-foreground">{{ $block['tag'] }}</span>{{ $block['text'] }}</p>
                            @elseif ($block['tag'] === 'img')
                                <p class="mt-2 font-mono text-xs text-muted-foreground">{{ $block['text'] !== '' ? __('tools/crawler-view.result.image', ['alt' => $block['text']]) : __('tools/crawler-view.result.image_no_alt') }}</p>
                            @elseif ($block['tag'] === 'li')
                                <p class="mt-1 pl-4 text-sm leading-relaxed">· {{ $block['text'] }}</p>
                            @else
                                <p class="mt-2 text-sm leading-relaxed">{{ $block['text'] }}</p>
                            @endif
                        @empty
                            <p class="text-sm text-muted-foreground">{{ __('tools/crawler-view.result.no_text') }}</p>
                        @endforelse

                        @if ($view->blocksTruncated)
                            <p class="mt-4 text-xs text-muted-foreground">{{ __('tools/crawler-view.result.text_truncated', ['limit' => \App\Services\Tools\CrawlerView::MAX_BLOCKS]) }}</p>
                        @endif
                    </div>
                </div>

                @if ($view->noscript !== '')
                    <div class="grid gap-2">
                        <h2 class="text-sm font-medium">{{ __('tools/crawler-view.result.noscript') }}</h2>
                        <p class="rounded-xl border border-border bg-background p-5 text-sm leading-relaxed">{{ \Illuminate\Support\Str::limit($view->noscript, 600) }}</p>
                    </div>
                @endif
            @endif
        </div>
    </form>

    <x-slot:explainer>
        <x-tools.prose :blocks="__('tools/crawler-view.explainer', ['home' => route('home'), 'megabytes' => ToolText::number(PageFetcher::MAX_BYTES / 1_000_000)])" />
    </x-slot:explainer>
</x-tools.page>
