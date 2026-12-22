@props([
    'title',
    'description',
    'url' => null,
    'publishedAt' => null,
    'modifiedAt' => null,
    'alternateLocales' => [],
])

@php
    $isoDate = fn (DateTimeInterface|string|null $date): ?string => $date instanceof DateTimeInterface
        ? $date->format(DateTimeInterface::ATOM)
        : $date;

    $published = $isoDate($publishedAt);
    $modified = $isoDate($modifiedAt);
@endphp

{{--
  Open Graph / Twitter card, shared by every public Blade layout so the two
  cannot drift apart. It takes the page title and description the layout has
  already composed rather than inventing a second set of strings. A page that
  passes a date is an article; every other page is a website.
--}}
<meta property="og:type"
      content="{{ $published || $modified ? 'article' : 'website' }}">
@if ($published)
    <meta property="article:published_time"
          content="{{ $published }}">
@endif
@if ($modified)
    <meta property="article:modified_time"
          content="{{ $modified }}">
@endif
<meta property="og:site_name"
      content="{{ config('app.name', 'Bilis') }}">
@if ($locale = config('locales.supported.'.app()->getLocale().'.og'))
    <meta property="og:locale"
          content="{{ $locale }}">
@endif
@foreach ($alternateLocales as $alternate)
    <meta property="og:locale:alternate"
          content="{{ $alternate }}">
@endforeach
<meta property="og:url"
      content="{{ $url ?? url()->current() }}">
<meta property="og:title"
      content="{{ $title }}">
<meta property="og:description"
      content="{{ $description }}">
<meta property="og:image"
      content="{{ asset('og.png') }}">
<meta property="og:image:width"
      content="1200">
<meta property="og:image:height"
      content="630">
<meta property="og:image:alt"
      content="{{ __('public/chrome.social_image', ['name' => config('app.name', 'Bilis')]) }}">

<meta name="twitter:card"
      content="summary_large_image">
<meta name="twitter:title"
      content="{{ $title }}">
<meta name="twitter:description"
      content="{{ $description }}">
<meta name="twitter:image"
      content="{{ asset('og.png') }}">
