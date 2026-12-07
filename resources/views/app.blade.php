@php
    $seo = $page['props']['seo'] ?? [];
    $title = $seo['title'] ?? config('app.name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0B1628">

        {{-- SEO metadata rendered server-side so crawlers receive it without JavaScript. --}}
        <title inertia>{{ $title }}</title>
        @if (! empty($seo['description']))
            <meta inertia="description" name="description" content="{{ $seo['description'] }}">
        @endif
        <meta name="robots" content="{{ $seo['robots'] ?? 'index, follow' }}">
        <link rel="canonical" href="{{ $seo['canonical'] ?? url()->current() }}">
        @foreach ($seo['alternates'] ?? [] as $hreflang => $href)
            <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
        @endforeach
        @if (! empty($seo['alternates']['en']))
            <link rel="alternate" hreflang="x-default" href="{{ $seo['alternates']['en'] }}">
        @endif
        <meta property="og:site_name" content="{{ $seo['site_name'] ?? 'Mega Inspire' }}">
        <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
        <meta property="og:title" content="{{ $title }}">
        @if (! empty($seo['description']))
            <meta property="og:description" content="{{ $seo['description'] }}">
        @endif
        <meta property="og:url" content="{{ $seo['canonical'] ?? url()->current() }}">
        <meta property="og:locale" content="{{ $seo['locale'] ?? 'en_MY' }}">
        @if (! empty($seo['image']))
            <meta property="og:image" content="{{ $seo['image'] }}">
            <meta name="twitter:image" content="{{ $seo['image'] }}">
        @endif
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $title }}">

        @foreach ($seo['schemas'] ?? [] as $schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        @endforeach

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('images/logo-mark.svg') }}">

        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        <x-inertia::head />
    </head>
    <body class="bg-white font-sans text-charcoal antialiased">
        <x-inertia::app />
    </body>
</html>
