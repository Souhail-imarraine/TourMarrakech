@props(['post'])

@php
    $locale = app()->getLocale();
    $image = $post->featuredImageUrl('medium');
    $srcset = $post->featuredImageSrcset();
@endphp

<article {{ $attributes->merge(['class' => 'card group relative flex h-full flex-col']) }}>
    <div class="relative aspect-[16/10] overflow-hidden bg-sand-200">
        @if ($image)
            <img src="{{ $image }}" alt="{{ $post->featured_image_alt ?? '' }}"
                 @if ($srcset) srcset="{{ $srcset }}" sizes="(max-width: 640px) 90vw, 380px" @endif
                 width="400" height="250" loading="lazy" decoding="async"
                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
        @endif

        @if ($post->category)
            <span class="badge absolute left-3 top-3 bg-brand-700 text-white">
                {{ $post->category->getTranslation('name', $locale, true) }}
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="text-lg font-semibold leading-snug">
            <a href="{{ $post->url() }}" class="after:absolute after:inset-0 hover:text-brand-700">
                {{ $post->translatedTitle() }}
            </a>
        </h3>

        @php $excerpt = $post->getTranslation('excerpt', $locale, true); @endphp
        @if (is_string($excerpt) && $excerpt !== '')
            <p class="mt-2 line-clamp-3 text-sm leading-6 text-ink-600">{{ $excerpt }}</p>
        @endif

        <p class="mt-auto pt-4 text-xs text-ink-500">
            @if ($post->author)
                {{ $post->author->name }} &middot;
            @endif
            <time datetime="{{ $post->published_at?->toDateString() }}">
                {{ $post->published_at?->format('M j, Y') }}
            </time>
            &middot; {{ $post->reading_minutes }} min read
        </p>
    </div>
</article>
