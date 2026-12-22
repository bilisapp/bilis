<x-layouts.blog :title="$post->title"
                :description="$post->description"
                :published-at="$post->date"
                :modified-at="$post->updated">
    <x-public.json-ld :nodes="$structuredData" />

    <article class="mx-auto max-w-3xl px-6 py-14 sm:py-16">
        <header>
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 font-mono text-[11px] tracking-[0.18em] text-muted-foreground uppercase">
                <a {{ public_href('blog.index') }}
                   class="transition-colors hover:text-foreground">{{ __('public/blog.name') }}</a>
                <span class="h-px w-6 bg-border"
                      aria-hidden="true"></span>
                <time datetime="{{ $post->date->toDateString() }}">{{ $post->displayDate($post->date) }}</time>
                @if ($post->author)
                    <span aria-hidden="true">·</span>
                    <span>{{ $post->author }}</span>
                @endif
                @if ($post->updated)
                    <span aria-hidden="true">·</span>
                    <span>{!! __('public/blog.updated', ['date' => '<time datetime="'.$post->updated->toDateString().'">'.e($post->displayDate($post->updated)).'</time>']) !!}</span>
                @endif
            </p>

            <h1 class="mt-4 text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $post->title }}</h1>

            {{-- The short answer when the post has one; the description is then
                 for the meta tags only, or the two would say it twice. --}}
            @if ($lead = $post->answer ?? $post->description)
                <p class="mt-4 text-base leading-relaxed text-muted-foreground">{{ $lead }}</p>
            @endif
        </header>

        @if ($toc !== [])
            {{-- Only long posts get one: a contents list for three headings
                 costs more attention than the scrolling it saves, so the
                 controller withholds it below four. --}}
            <nav class="mt-10 rounded-xl border border-border bg-card px-5 py-4"
                 aria-label="{{ __('public/blog.on_this_page') }}">
                <p class="font-mono text-[11px] tracking-[0.18em] text-muted-foreground uppercase">{{ __('public/blog.on_this_page') }}</p>

                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($toc as $entry)
                        <li @class(['pl-4' => $entry['level'] === 3])>
                            <a href="#{{ $entry['id'] }}"
                               class="text-muted-foreground transition-colors hover:text-foreground">
                                {{ $entry['title'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div class="docs-prose mt-10">
            {!! $rendered->html !!}
        </div>

        <x-public.faq :entries="$post->faq"
                      class="mt-12" />

        @if ($neighbours['newer'] || $neighbours['older'])
            {{-- Named by age rather than by direction: on a list that runs
                 newest first, "previous" means the opposite thing depending
                 on whether the reader is thinking about the page or the
                 calendar. --}}
            <nav class="mt-16 grid gap-3 border-t border-border pt-8 sm:grid-cols-2"
                 aria-label="{{ __('public/blog.more_posts') }}">
                @if ($older = $neighbours['older'])
                    <a href="{{ $older->url() }}"
                       class="rounded-xl border border-border bg-card px-4 py-3 transition-colors hover:bg-accent hover:text-accent-foreground">
                        <span class="block font-mono text-[11px] tracking-[0.18em] text-muted-foreground uppercase">{{ __('public/blog.older') }}</span>
                        <span class="mt-1 block text-sm font-medium">{{ $older->title }}</span>
                    </a>
                @endif

                @if ($newer = $neighbours['newer'])
                    <a href="{{ $newer->url() }}"
                       class="rounded-xl border border-border bg-card px-4 py-3 transition-colors hover:bg-accent hover:text-accent-foreground sm:col-start-2 sm:text-right">
                        <span class="block font-mono text-[11px] tracking-[0.18em] text-muted-foreground uppercase">{{ __('public/blog.newer') }}</span>
                        <span class="mt-1 block text-sm font-medium">{{ $newer->title }}</span>
                    </a>
                @endif
            </nav>
        @endif

        <p class="mt-8 flex flex-wrap items-center gap-x-4 gap-y-2 font-mono text-[11px] tracking-[0.18em] text-muted-foreground uppercase">
            <a {{ public_href('blog.index') }}
               class="transition-colors hover:text-foreground">{{ __('public/blog.all_posts') }}</a>
            <span class="h-px w-6 bg-border"
                  aria-hidden="true"></span>
            <a {{ public_href('blog.feed') }}
               class="transition-colors hover:text-foreground">{{ __('public/blog.feed') }}</a>
        </p>
    </article>
</x-layouts.blog>
