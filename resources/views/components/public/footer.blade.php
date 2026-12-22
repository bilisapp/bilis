{{-- The one public footer, shared by every surface a logged-out visitor can
     reach: the mark and one line of what Bilis is, four columns of links that
     match the header's menus, and the operator's legal identity. The styleguide lives here
     rather than in the header: it is a resource for people building on
     Bilis, not a sales surface. --}}
@props(['wide' => false])

@php
    $t = fn (string $key, array $replace = []): string => __("public/chrome.footer.{$key}", $replace);
    $name = config('app.name', 'Bilis');

    $link = fn (array $item): array => ['label' => $item['name'], 'page' => $item['page'], 'params' => $item['params'], 'fragment' => $item['fragment']];

    /* The same destinations as the header's menus, in full. */
    $columns = [
        ['heading' => __('public/chrome.nav.features'), 'links' => [
            ...array_map($link, array_merge(...array_values(\App\Services\Localization\PublicMenu::features()))),
            ['label' => __('public/chrome.menu.all_features'), 'page' => 'features'],
        ]],
        ['heading' => $t('tools'), 'links' => [
            ...array_map(fn (array $tool): array => ['label' => $tool['name'], 'page' => $tool['route']], \App\Services\Tools\ToolCatalog::all()),
            ['label' => __('public/chrome.menu.all_tools'), 'page' => 'tools.index'],
        ]],
        ['heading' => $t('learn'), 'links' => [
            ['label' => __('public/chrome.nav.docs'), 'page' => 'docs.index'],
            ['label' => __('public/chrome.menu.items.quickstart.name'), 'page' => 'docs.show', 'params' => ['section' => 'getting-started', 'page' => 'quickstart']],
            ['label' => __('public/chrome.nav.blog'), 'page' => 'blog.index'],
            ['label' => $t('glossary'), 'page' => 'glossary.index'],
            ['label' => __('public/chrome.menu.items.datadog.name'), 'page' => 'compare.datadog'],
            ['label' => $t('styleguide'), 'page' => 'styleguide'],
        ]],
        ['heading' => $t('company'), 'links' => [
            ['label' => __('public/chrome.nav.pricing'), 'page' => 'pricing'],
            ['label' => $t('contact'), 'page' => 'contact.show'],
            ['label' => $t('github'), 'url' => config('bilis.github_url')],
            ['label' => $t('security'), 'url' => config('bilis.github_url').'/blob/main/SECURITY.md'],
            ['label' => $t('terms'), 'page' => 'terms'],
            ['label' => $t('privacy'), 'page' => 'privacy'],
        ]],
    ];

    /* This page in every language it exists in, by locale. */
    $pages = app(\App\Services\Localization\PublicPages::class);
    $current = $pages->current();
    $locales = $current === null ? [] : $pages->locales($current['page'], $current['params']);
@endphp

<footer {{ $attributes->merge(['class' => 'border-t border-border']) }}>
    <div @class([
        'mx-auto grid gap-12 px-4 py-16 sm:px-6 lg:grid-cols-[14rem_1fr] lg:gap-16',
        'max-w-7xl' => $wide,
        'max-w-content' => ! $wide,
    ])>
        <div class="flex flex-col gap-4">
            <img src="/logo-mark.svg"
                 alt=""
                 class="h-6 w-auto self-start dark:hidden"
                 width="20790"
                 height="4080">
            <x-marketing.logo-mark class="hidden h-6 w-auto self-start dark:block" />
            <p class="max-w-xs text-sm leading-relaxed text-muted-foreground">
                {{ $t('tagline', ['name' => $name]) }}
            </p>
        </div>

        <nav class="grid grid-cols-2 gap-x-8 gap-y-10 md:grid-cols-4" aria-label="{{ $t('label') }}">
            @foreach ($columns as $column)
                <div>
                    <p class="text-sm font-semibold">{{ $column['heading'] }}</p>
                    <ul class="mt-4 flex flex-col gap-2.5">
                        @foreach ($column['links'] as $item)
                            <li>
                                <a @isset($item['page']) {{ public_href($item['page'], $item['params'] ?? [], $item['fragment'] ?? '') }} @else href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" @endisset
                                   class="text-sm text-muted-foreground transition-colors hover:text-foreground">{{ $item['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
    </div>

    {{-- Operator identification, as Slovak and EU rules require on a business website. --}}
    <div class="border-t border-border">
        <div @class([
            'mx-auto px-4 py-6 text-xs leading-relaxed text-muted-foreground sm:px-6',
            'max-w-7xl' => $wide,
            'max-w-content' => ! $wide,
        ])>
            @if (count($locales) > 1)
                {{-- Plain links, no script and no redirect: the address is the language. The
                     current one is text, because the header owns the page's `aria-current`. --}}
                <nav class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-1"
                     aria-label="{{ __('public/chrome.languages') }}"
                     data-test="languages">
                    @foreach ($locales as $locale)
                        @php($language = $pages::hreflang($locale))
                        @if ($locale === app()->getLocale())
                            <span lang="{{ $language }}"
                                  class="text-foreground">{{ config("locales.supported.{$locale}.label") }}</span>
                        @else
                            <a href="{{ $pages->url($current['page'], $current['params'], $locale) }}"
                               hreflang="{{ $language }}"
                               lang="{{ $language }}"
                               class="transition-colors hover:text-foreground">{{ config("locales.supported.{$locale}.label") }}</a>
                        @endif
                    @endforeach
                </nav>
            @endif

            <p>
                {!! $t('operator', [
                    'name' => e($name),
                    'operator' => '<span class="text-foreground">'.e(config('legal.operator.name')).'</span>',
                    'address' => e(config('legal.operator.address')),
                    'country' => e(config('legal.operator.country')),
                ]) !!}
            </p>
            <p class="mt-1">
                IČO {{ config('legal.operator.company_id') }} ·
                DIČ {{ config('legal.operator.tax_id') }}
                @if (config('legal.operator.vat_id'))
                    · IČ DPH {{ config('legal.operator.vat_id') }}
                @endif
                · {{ $t('register', ['register' => config('legal.operator.register')]) }}
            </p>
        </div>
    </div>
</footer>
