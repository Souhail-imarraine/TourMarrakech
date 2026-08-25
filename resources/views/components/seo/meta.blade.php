@props(['seo', 'noindex' => false])

{{-- Every tag here comes from SeoResolver, which always resolves a value, so this block
     can never render a page with a missing title, description or canonical. --}}
<title>{{ $seo->title }}</title>
<meta name="description" content="{{ $seo->description }}">
<link rel="canonical" href="{{ $seo->canonical }}">
<meta name="robots" content="{{ $noindex ? 'noindex, follow' : $seo->robots }}">

<meta property="og:site_name" content="{{ config('marrakech.brand.name') }}">
<meta property="og:type" content="{{ $seo->ogType }}">
<meta property="og:title" content="{{ $seo->ogTitle() }}">
<meta property="og:description" content="{{ $seo->ogDescription() }}">
<meta property="og:url" content="{{ $seo->canonical }}">
<meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
@if ($seo->ogImage)
    <meta property="og:image" content="{{ $seo->ogImage }}">
    <meta property="og:image:alt" content="{{ $seo->ogTitle() }}">
@endif
@if ($seo->publishedTime)
    <meta property="article:published_time" content="{{ $seo->publishedTime }}">
@endif
@if ($seo->modifiedTime)
    <meta property="article:modified_time" content="{{ $seo->modifiedTime }}">
@endif

<meta name="twitter:card" content="{{ $seo->twitterCard() }}">
<meta name="twitter:title" content="{{ $seo->twitterTitle() }}">
<meta name="twitter:description" content="{{ $seo->twitterDescription() }}">
@if ($seo->twitterImage())
    <meta name="twitter:image" content="{{ $seo->twitterImage() }}">
@endif

{{-- hreflang is emitted as soon as a second locale is enabled; with one locale a
     self-referencing alternate adds nothing, so it is omitted rather than faked. --}}
@if (\App\Support\Locales::isMultilingual())
    @foreach (\App\Support\Locales::alternates() as $alternate)
        <link rel="alternate" hreflang="{{ $alternate['locale'] }}" href="{{ $alternate['url'] }}">
    @endforeach
    {{-- x-default points at the primary language, which is what a user with an
         unmatched Accept-Language should land on. --}}
    <link rel="alternate" hreflang="x-default"
          href="{{ collect(\App\Support\Locales::alternates())->firstWhere('locale', \App\Support\Locales::default())['url'] ?? $seo->canonical }}">
@endif
