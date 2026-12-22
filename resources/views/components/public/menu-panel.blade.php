{{-- One open menu: under the header on a wide screen, a full screen that
     slides over the main list on a small one.

     A native popover, so opening, Escape, clicking outside and "one at a
     time" are the browser's job and the menu works on the pages that load no
     JavaScript. The drawing beside the columns follows the item under the
     pointer or the focus; that is CSS too (`menu-plate` in app.css). --}}
@props(['id', 'title', 'groups', 'headings', 'wide' => false])

<div id="{{ $id }}"
     popover
     data-public-menu
     class="top-16 bottom-auto h-[calc(100dvh-4rem)] w-full max-w-none flex-col overflow-y-auto border-t border-border bg-background text-foreground backdrop:top-16 backdrop:bg-black/30 open:flex lg:h-auto lg:max-h-[calc(100dvh-4rem)] lg:border-b">
    <button type="button"
            popovertarget="{{ $id }}"
            popovertargetaction="hide"
            aria-label="{{ __('public/chrome.menu.back') }}"
            class="flex h-14 shrink-0 items-center gap-2 border-b border-border px-4 text-left text-lead font-semibold sm:px-6 lg:hidden">
        <svg viewBox="0 0 16 16" class="size-4 fill-none stroke-current stroke-[1.5]" aria-hidden="true"><path d="M10 3 5 8l5 5" /></svg>
        {{ $title }}
    </button>

    <div @class([
        'mx-auto w-full px-4 py-6 sm:px-6 lg:pt-7 lg:pb-0',
        'max-w-7xl' => $wide,
        'max-w-content' => ! $wide,
    ])>
        <div class="relative lg:min-h-80 lg:pr-88" data-menu-columns>
            <div class="grid gap-6 sm:grid-cols-3">
                @foreach ($groups as $group => $items)
                    <div>
                        <p class="text-caption text-muted-foreground">{{ $headings[$group] }}</p>
                        <ul class="mt-2">
                            @foreach ($items as $item)
                                <li>
                                    <a {{ public_href($item['page'], $item['params'], $item['fragment']) }}
                                       class="-mx-3 flex flex-col gap-0.5 rounded-lg px-3 py-2.5 transition-colors hover:bg-accent focus-visible:bg-accent focus-visible:outline-none">
                                        <span class="text-lead leading-6 font-medium">{{ $item['name'] }}</span>
                                        <span class="text-body text-muted-foreground">{{ $item['detail'] }}</span>
                                    </a>
                                    @if ($item['plate'])
                                        <div class="menu-plate paper absolute top-0 right-0 h-80 w-80 flex-col justify-between rounded-lg p-6"
                                             aria-hidden="true">
                                            <p class="text-xl leading-tight font-semibold tracking-tight text-balance">{{ $item['plate']['line'] }}</p>
                                            <img src="{{ $item['plate']['image'] }}"
                                                 alt=""
                                                 loading="lazy"
                                                 class="m-auto max-h-44 w-auto max-w-full">
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            {{ $plate ?? '' }}
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-x-7 gap-y-3 border-t border-border py-4 text-body font-medium">
            {{ $slot }}
        </div>
    </div>
</div>
