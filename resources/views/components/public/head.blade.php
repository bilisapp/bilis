{{-- Everything in the <head> that every public surface shares.

     Kept in one place because the parts that must agree — the pre-paint
     ground and the `theme-color` metas against `--background`, the social
     card, the appearance script — are exactly the parts that silently drift
     when each layout carries its own copy. The slot takes whatever one
     surface needs on top.

     `publishedAt` and `modifiedAt` (a date object or an ISO 8601 string) are
     for pages with a real date: either one makes the social card an article. --}}
@props([
    'title',
    'description',
    'robots' => null,
    'publishedAt' => null,
    'modifiedAt' => null,
])

@php
    /*
     * The canonical address is the configured origin plus the path, never the
     * request's host or query string: `www.`, plain `http` and `?topic=`
     * variants all name the page they are a copy of.
     */
    $canonical = rtrim(config('app.url'), '/').(request()->path() === '/' ? '' : '/'.request()->path());

    /*
     * The page's other languages, on the configured origin too. The set is the
     * same on each of them and names the page itself, which is what makes a
     * search engine believe it.
     */
    $pages = app(\App\Services\Localization\PublicPages::class);
    $current = $pages->current();
    $alternates = $current === null ? [] : array_map(
        \App\Services\Seo\StructuredData::canonical(...),
        $pages->alternates($current['page'], $current['params']),
    );
    $alternateLocales = $alternates === [] ? [] : array_map(
        fn (string $locale): string => (string) config("locales.supported.{$locale}.og"),
        array_diff($pages->locales($current['page'], $current['params']), [app()->getLocale()]),
    );

    /*
     * IBM Plex Mono is a per-account choice inside the app. The styleguide is
     * the one public page that honours it; everywhere else its three files
     * would be preloaded and never drawn.
     */
    $fonts = request()->routeIs('styleguide') && ($font ?? null) === 'ibm-plex-mono'
        ? null
        : ['geist', 'geist-mono'];
@endphp

<meta charset="utf-8">
<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>{{ $title }}</title>
<meta name="description"
      content="{{ $description }}">
<link rel="canonical"
      href="{{ $canonical }}">
@foreach ($alternates as $language => $href)
    <link rel="alternate"
          hreflang="{{ $language }}"
          href="{{ $href }}">
@endforeach
@if ($robots)
    <meta name="robots"
          content="{{ $robots }}">
@endif

<x-social-meta :title="$title"
               :description="$description"
               :url="$canonical"
               :published-at="$publishedAt"
               :modified-at="$modifiedAt"
               :alternate-locales="$alternateLocales" />

<x-public.json-ld :nodes="\App\Services\Seo\StructuredData::site()" />

{{-- Public pages follow the operating system only; the appearance toggle lives in the app. --}}
<script nonce="{{ $cspNonce ?? '' }}">
    if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
        document.documentElement.classList.add('dark');
    }
</script>

{{-- Paint the page ground before the stylesheet lands, so there is no flash.
     These two values are `--background` in each mode and must stay equal to
     it; tests/Feature/MarketingHeroTest.php pins them. --}}
<style nonce="{{ $cspNonce ?? '' }}">
    html {
        background-color: hsl(225 20% 97%);
    }

    html.dark {
        background-color: hsl(225 14% 8%);
    }
</style>

<link rel="icon"
      href="/favicon.ico"
      sizes="16x16 32x32 48x48 64x64">
<link rel="icon"
      href="/favicon.svg"
      type="image/svg+xml">
<link rel="apple-touch-icon"
      sizes="180x180"
      href="/apple-touch-icon.png">

<meta name="theme-color"
      content="#f6f7f9"
      media="(prefers-color-scheme: light)">
<meta name="theme-color"
      content="#111317"
      media="(prefers-color-scheme: dark)">

{{ $slot }}

@fonts($fonts)

@if (config('bilis.analytics.script_url'))
    <script defer
            nonce="{{ $cspNonce ?? '' }}"
            src="{{ config('bilis.analytics.script_url') }}"
            data-website-id="{{ config('bilis.analytics.website_id') }}"></script>
@endif
