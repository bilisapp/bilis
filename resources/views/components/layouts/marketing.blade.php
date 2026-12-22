@props([
    'title' => null,
    'description' => null,
    'current' => null,
    'paper' => false,
])

@php
    $pageTitle = $title
        ? $title.' — '.config('app.name', 'Bilis')
        : __('public/chrome.title', ['name' => config('app.name', 'Bilis')]);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <x-public.head :title="$pageTitle"
                       :description="$description ?? __('public/chrome.description')">
            {{-- Marketing pages are Blade only: the stylesheet, never the Inertia bundle. --}}
            @vite('resources/css/app.css')
        </x-public.head>
    </head>
    <body class="min-h-dvh bg-background font-sans text-foreground antialiased">
    <x-public.header :current="$current" :paper="$paper" />

        <main>
            {{ $slot }}
        </main>

    <x-public.footer />

        @stack('scripts')
    </body>
</html>
