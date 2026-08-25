@props([
    'item',
    'breadcrumbs' => [],
    'related' => null,
    'relatedTitle' => 'You might also like',
])

@php
    $locale = app()->getLocale();
    $title = $item->translatedTitle();
    $summary = $item->getTranslation('short_description', $locale, true);
    $body = $item->getTranslation('description', $locale, true);
    $image = $item->featuredImageUrl('large');
    $srcset = $item->featuredImageSrcset();
    $faqs = $item->relationLoaded('faqs') ? $item->faqs : collect();
@endphp

<article class="container-page py-8">
    <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

    <header class="max-w-3xl">
        @if ($item->relationLoaded('categories') && $item->primaryCategory())
            <a href="{{ $item->primaryCategory()->url() }}" class="badge bg-brand-50 text-brand-700">
                {{ $item->primaryCategory()->getTranslation('name', $locale, true) }}
            </a>
        @endif

        <h1 class="mt-3 text-3xl font-bold leading-tight sm:text-4xl">{{ $title }}</h1>

        @if ($summary)
            <p class="mt-3 text-lg leading-8 text-ink-600">{{ $summary }}</p>
        @endif
    </header>

    @if ($image)
        {{-- The detail hero is the LCP element, so it loads eagerly at high priority
             while every other image on the page stays lazy. --}}
        <figure class="mt-6">
            <div class="overflow-hidden rounded-2xl bg-sand-200">
                {{-- The detail hero is this page's LCP element, so it loads eagerly at high
                     priority while every other image on the page stays lazy. --}}
                <img src="{{ $image }}" alt="{{ $title }}"
                     @if ($srcset) srcset="{{ $srcset }}" sizes="(max-width: 1024px) 100vw, 820px" @endif
                     width="1200" height="675" fetchpriority="high" decoding="async"
                     class="aspect-[16/9] w-full object-cover">
            </div>
            <figcaption>
                <x-ui.image-credit :path="$item->featured_image" />
            </figcaption>
        </figure>
    @endif

    <div class="mt-10 grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="min-w-0">
            @if ($body)
                <div class="prose-article">{!! $body !!}</div>
            @endif

            {{ $slot }}

            @if ($faqs->isNotEmpty())
                <section class="mt-12" aria-labelledby="faq-heading">
                    <h2 id="faq-heading" class="text-2xl font-bold">Frequently asked questions</h2>
                    <dl class="mt-5 divide-y divide-ink-100 border-y border-ink-100">
                        @foreach ($faqs as $faq)
                            <div class="py-4">
                                <dt class="text-sm font-semibold text-ink-900">
                                    {{ $faq->getTranslation('question', $locale, true) }}
                                </dt>
                                <dd class="mt-2 text-sm leading-7 text-ink-600">
                                    {{ $faq->getTranslation('answer', $locale, true) }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            <x-ui.enquiry :item="$item" />

            <x-ui.reviews :item="$item" />

            <x-ui.trust-note :item="$item" />
        </div>

        <aside class="lg:sticky lg:top-28 lg:self-start">
            {{ $sidebar ?? '' }}
        </aside>
    </div>

    @if ($related && $related->isNotEmpty())
        {{-- Automatic internal links, overridable per item in the admin (§13). --}}
        <section class="mt-16" aria-labelledby="related-heading">
            <h2 id="related-heading" class="mb-6 text-2xl font-bold">{{ $relatedTitle }}</h2>
            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($related as $relatedItem)
                    <li><x-ui.card :item="$relatedItem" class="h-full" /></li>
                @endforeach
            </ul>
        </section>
    @endif
</article>
