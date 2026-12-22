{{-- The one public header and its menus.

     The landing page, the docs, the blog and the styleguide all wear it, so
     the only thing that varies is the container width (the docs and the
     styleguide need the wide grid), an optional badge naming the surface,
     which nav item is current, and `paper` for the page whose first band is
     cream. A visitor moving between them should not be able to tell that one
     is Blade and another is Inertia.

     Features, Learn and the small-screen menu are native popovers
     (<x-public.menu-panel>), because the docs and the blog load no script.
     What they link to is App\Services\Localization\PublicMenu.

     `mark-live` lights the three tail stripes in sequence. It only reaches
     them because the mark is inline SVG here rather than an <img>, and it
     stops under prefers-reduced-motion.

     Its words are in lang/{locale}/public/chrome.php, and a link goes to the
     current language's page where there is one. --}}
@props([
    'wide' => false,
    'badge' => null,
    'current' => null,
    'paper' => false,
])

@php
    use App\Services\Localization\PublicMenu;

    $m = fn (string $key): string => __("public/chrome.menu.{$key}");
    $github = config('bilis.github_url');
    $team = auth()->user()?->currentTeam;

    /* A link has a page, a menu has the popover it opens. */
    $nav = [
        ['key' => 'mcp', 'label' => __('public/chrome.nav.mcp'), 'page' => 'features.mcp'],
        ['key' => 'features', 'label' => __('public/chrome.nav.features'), 'menu' => 'menu-features'],
        ['key' => 'learn', 'label' => $m('learn'), 'menu' => 'menu-learn'],
        ['key' => 'docs', 'label' => __('public/chrome.nav.docs'), 'page' => 'docs.index'],
        ['key' => 'pricing', 'label' => __('public/chrome.nav.pricing'), 'page' => 'pricing'],
    ];

    $active = match (true) {
        in_array($current, ['blog', 'tools', 'glossary', 'compare'], true) => 'learn',
        $current === 'feature' => 'features',
        default => $current,
    };
@endphp

<header @class([
    'public-header sticky top-0 z-30 border-b border-border bg-background/90 backdrop-blur',
    'not-dark:public-header-paper' => $paper,
])>
    <div @class([
        'mx-auto flex h-16 items-center justify-between gap-4 px-4 sm:px-6',
        'max-w-7xl' => $wide,
        'max-w-content' => ! $wide,
    ])>
        <div class="flex min-w-0 items-center gap-6">
            <div class="flex min-w-0 items-center gap-2.5">
                <a {{ public_href('home') }}
                   class="mark-live flex shrink-0 items-center gap-2.5">
                    {{-- The wide mark where there is room to run; the square mark where there is not. --}}
                    <x-marketing.logo-mark class="hidden h-6 w-auto sm:block" />
                    <x-marketing.logo-icon class="size-7 sm:hidden" />
                    <span class="text-lg font-semibold tracking-tight">{{ config('app.name', 'Bilis') }}</span>
                </a>

                @if ($badge)
                    <x-ui.badge class="hidden uppercase tracking-label sm:inline-flex">{{ $badge }}</x-ui.badge>
                @endif
            </div>

            <nav class="hidden items-center gap-1 text-sm font-medium whitespace-nowrap lg:flex"
                 aria-label="{{ $m('label') }}">
                @foreach ($nav as $item)
                    @php($class = 'flex h-9 items-center gap-1.5 rounded-md px-3 transition-colors hover:bg-accent hover:text-accent-foreground '.($active === $item['key'] ? 'text-foreground' : 'text-muted-foreground'))
                    @isset($item['menu'])
                        <button type="button"
                                popovertarget="{{ $item['menu'] }}"
                                class="{{ $class }}">
                            {{ $item['label'] }}
                            <svg viewBox="0 0 12 12" class="size-3 fill-none stroke-current stroke-[1.5] transition-transform" aria-hidden="true"><path d="m2.5 4.5 3.5 3.5 3.5-3.5" /></svg>
                        </button>
                    @else
                        <a {{ public_href($item['page']) }}
                           @if ($current === $item['key']) aria-current="page" @endif
                           class="{{ $class }}">{{ $item['label'] }}</a>
                    @endisset
                @endforeach
            </nav>
        </div>

        <div class="flex shrink-0 items-center gap-1 text-sm font-medium whitespace-nowrap">
            <a href="{{ $github }}"
               class="hidden h-9 items-center rounded-md px-3 text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground lg:flex"
               target="_blank"
               rel="noopener noreferrer">{{ __('public/chrome.nav.source') }}</a>

            @auth
                @if ($team)
                    <x-ui.button :href="route('dashboard', $team)">{{ __('public/chrome.nav.open_app') }}</x-ui.button>
                @endif
            @else
                <a href="{{ route('login') }}"
                   class="hidden h-9 items-center rounded-md px-3 text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground sm:flex">{{ __('public/chrome.nav.log_in') }}</a>
                <x-ui.button class="ml-1" :href="route('register')">{{ __('public/chrome.nav.get_started') }}</x-ui.button>
            @endauth

            <button type="button"
                    popovertarget="menu-main"
                    class="-mr-2 flex size-10 items-center justify-center rounded-md lg:hidden">
                <span class="sr-only">{{ $m('label') }}</span>
                <svg viewBox="0 0 20 20" class="size-5 fill-none stroke-current stroke-[1.5]" aria-hidden="true">
                    <path data-menu-closed d="M3 5.5h14M3 10h14M3 14.5h14" />
                    <path data-menu-open d="m4.5 4.5 11 11m0-11-11 11" />
                </svg>
            </button>
        </div>
    </div>
</header>

{{-- The small-screen menu. Its two submenus are the panels below: a popover
     opened from inside another stays on top of it, and "back" closes it. --}}
<div id="menu-main"
     popover
     data-public-menu
     class="top-16 bottom-auto h-[calc(100dvh-4rem)] w-full max-w-none flex-col border-t border-border bg-background text-foreground open:flex lg:hidden!">
    <nav class="flex-1 overflow-y-auto px-4 sm:px-6" aria-label="{{ $m('label') }}">
        @foreach ($nav as $item)
            @isset($item['menu'])
                <button type="button"
                        popovertarget="{{ $item['menu'] }}"
                        class="flex h-15 w-full items-center justify-between border-b border-border text-xl font-semibold tracking-tight">
                    {{ $item['label'] }}
                    <svg viewBox="0 0 16 16" class="size-4 fill-none stroke-current stroke-[1.5]" aria-hidden="true"><path d="m6 3 5 5-5 5" /></svg>
                </button>
            @else
                <a {{ public_href($item['page']) }}
                   @if ($current === $item['key']) aria-current="page" @endif
                   class="flex h-15 items-center border-b border-border text-xl font-semibold tracking-tight">{{ $item['label'] }}</a>
            @endisset
        @endforeach
        <a href="{{ $github }}"
           target="_blank"
           rel="noopener noreferrer"
           class="flex h-15 items-center border-b border-border text-xl font-semibold tracking-tight">{{ __('public/chrome.nav.source') }}</a>
    </nav>

    @guest
        <div class="grid shrink-0 grid-cols-2 gap-3 border-t border-border p-4 sm:px-6">
            <x-ui.button size="lg" variant="outline" :href="route('login')">{{ __('public/chrome.nav.log_in') }}</x-ui.button>
            <x-ui.button size="lg" :href="route('register')">{{ __('public/chrome.nav.get_started') }}</x-ui.button>
        </div>
    @endguest
</div>

<x-public.menu-panel id="menu-features"
                     :title="__('public/chrome.nav.features')"
                     :groups="PublicMenu::features()"
                     :headings="['see' => $m('see'), 'know' => $m('know'), 'fix' => $m('fix')]"
                     :wide="$wide">
    <a {{ public_href('features') }}
       @if ($current === 'features') aria-current="page" @endif
       class="underline-offset-4 hover:underline">{{ $m('all_features') }}</a>
    <a {{ public_href('compare.datadog') }}
       class="text-muted-foreground underline-offset-4 hover:text-foreground hover:underline">{{ $m('items.datadog.name') }}</a>
</x-public.menu-panel>

<x-public.menu-panel id="menu-learn"
                     :title="$m('learn')"
                     :groups="PublicMenu::learn()"
                     :headings="['read' => $m('read'), 'tools' => __('public/chrome.footer.tools'), 'compare' => $m('compare')]"
                     :wide="$wide">
    <x-slot:plate>
        <div class="paper absolute top-0 right-0 hidden h-80 w-80 flex-col justify-between rounded-lg p-6 lg:flex" aria-hidden="true">
            <p class="text-xl leading-tight font-semibold tracking-tight text-balance">{{ $m('learn_plate') }}</p>
            <img src="/plates/flounder.webp" alt="" loading="lazy" class="m-auto max-h-44 w-auto max-w-full">
        </div>
    </x-slot:plate>
    <a {{ public_href('tools.index') }}
       class="underline-offset-4 hover:underline">{{ $m('all_tools') }}</a>
    <a {{ public_href('docs.index') }}
       class="text-muted-foreground underline-offset-4 hover:text-foreground hover:underline">{{ __('public/chrome.nav.docs') }}</a>
</x-public.menu-panel>
