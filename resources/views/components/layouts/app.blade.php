<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      dir="{{ \App\Support\Locales::isRtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <x-seo.meta :seo="$seo" :noindex="$noindex ?? false" />

    {{-- Starts the LCP image downloading before the parser reaches the <img>. Only pages
         that declare a hero image emit this; a wrong preload wastes bandwidth. --}}
    @isset($heroPreload)
        {{-- href is the fallback for browsers that do not act on imagesrcset; without it
             they would skip the preload entirely and discover the image late. --}}
        <link rel="preload" as="image"
              href="{{ $heroPreload['fallback'] ?? '' }}"
              imagesrcset="{{ $heroPreload['srcset'] }}"
              imagesizes="{{ $heroPreload['sizes'] ?? '100vw' }}"
              fetchpriority="high">
    @endisset

    {{-- Self-hosted: the Google Fonts stylesheet was render-blocking and delayed the LCP
         image by over a second on throttled mobile. Preloaded because it is used by the
         h1 that sits beside the hero. --}}
    <link rel="preload" as="font" type="font/woff2" crossorigin
          href="{{ asset('fonts/playfair-display-latin.woff2') }}">

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <x-seo.schema :schema="$schema ?? []" />

    {{-- Last in the head, async, and production-only (§32). --}}
    <x-site.analytics />
</head>
{{-- data-authenticated tells the favourites script whether to mirror to an account. --}}
<body class="flex min-h-screen flex-col bg-white"
      @auth data-authenticated="1" @endauth>
    {{-- Skip link: the header has a lot of navigation before the content starts. --}}
    <a href="#main"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg
              focus:bg-ink-900 focus:px-4 focus:py-2 focus:text-white">
        Skip to content
    </a>

    <x-site.header />

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <x-site.footer />
</body>
</html>
