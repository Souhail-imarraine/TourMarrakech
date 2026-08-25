@props([
    'item',
    'badge' => null,
    'width' => null,
])

@php
    /** @var \App\Domain\Shared\Models\ContentModel $item */
    $locale = app()->getLocale();
    $title = $item->translatedTitle();
    $image = $item->featuredImageUrl('medium');
    $srcset = $item->featuredImageSrcset();
    $favouriteKey = $item->contentType().':'.$item->getKey();

    $category = $item->relationLoaded('categories') ? $item->primaryCategory() : null;

    // Badge = broad family ("FOOD"); subtitle = the specific descriptor ("Food Tour"),
    // so the two lines carry different information instead of repeating each other.
    $badgeLabel = $badge ?? $category?->rootName($locale) ?? $item->typeLabel();
    // Darkened until white badge text clears WCAG AA — the raw accent does not.
    $accent = $category?->badgeColour() ?? '#b74815';
    $subtitle = $item->cardSubtitle();

    $price = $item->price_from ?? $item->price_per_night_from ?? $item->admission_price ?? null;
    $currency = $item->admission_price !== null ? ($item->admission_currency ?? 'MAD') : ($item->currency ?? 'EUR');
    $symbol = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'MAD' => 'MAD '][$currency] ?? $currency.' ';
@endphp

{{-- `relative` anchors the stretched link that makes the whole card clickable. --}}
<article {{ $attributes->merge(['class' => 'card group relative flex flex-col '.($width ?? '')]) }}>
    <div class="relative aspect-[4/3] overflow-hidden bg-sand-200">
        @if ($image)
            {{-- sizes tells the browser the card is ~270px, so it picks the 400w variant
                 (about 2KB) instead of the 1200w original. --}}
            <img src="{{ $image }}" alt="{{ $title }}"
                 @if ($srcset) srcset="{{ $srcset }}" sizes="(max-width: 640px) 90vw, 280px" @endif
                 width="400" height="300" loading="lazy" decoding="async"
                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
        @else
            <div class="flex h-full w-full items-center justify-center text-ink-300" aria-hidden="true">
                <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/>
                    <path d="m4 18 5-5 4 4 3-2 4 4" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        @endif

        <span class="badge absolute left-3 top-3 text-white shadow-sm"
              style="background-color: {{ $accent }}">
            {{ $badgeLabel }}
        </span>

        <button type="button" x-data="favouriteToggle('{{ $favouriteKey }}')" @click="toggle()"
                :aria-pressed="saved" aria-label="Save {{ $title }}"
                {{-- z-10 keeps the heart above the stretched card link, which would otherwise
                     swallow the click. --}}
                class="absolute right-3 top-3 z-10 grid h-9 w-9 place-items-center rounded-full bg-white/90 text-ink-600
                       backdrop-blur transition hover:bg-white hover:text-brand-700">
            <svg class="h-4 w-4" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
                 :fill="saved ? 'currentColor' : 'none'" :class="saved && 'text-brand-500'" aria-hidden="true">
                <path d="M12 20s-7-4.4-7-9.3A4.2 4.2 0 0 1 12 8a4.2 4.2 0 0 1 7 2.7C19 15.6 12 20 12 20Z" stroke-linejoin="round"/>
            </svg>
        </button>

        {{-- Rating pill. Renders only from real review data — seeded content carries none,
             so no card ever shows an invented score (master prompt §12). --}}
        @if ($item->rating)
            <span class="absolute bottom-3 right-3 flex items-center gap-1 rounded-md bg-white/95 px-2 py-1
                         text-xs font-semibold text-ink-800 shadow-sm">
                <svg class="h-3.5 w-3.5 text-brand-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="m10 2 2.4 5 5.6.8-4 3.9 1 5.5-5-2.6-5 2.6 1-5.5-4-3.9 5.6-.8L10 2Z"/>
                </svg>
                {{ number_format((float) $item->rating, 1) }}
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-4">
        <h3 class="text-[15px] font-semibold leading-snug">
            <a href="{{ $item->url() }}" class="after:absolute after:inset-0 hover:text-brand-700">
                {{ $title }}
            </a>
        </h3>

        @if ($subtitle)
            <p class="mt-1 text-xs text-ink-500">{{ $subtitle }}</p>
        @endif

        <div class="mt-auto flex items-end justify-between gap-3 pt-4">
            @if ($price)
                <p class="text-xs text-ink-500">
                    from <span class="text-[15px] font-bold text-ink-900">{{ $symbol }}{{ (int) $price }}</span>
                </p>
            @elseif ($item->is_free)
                <p class="text-[15px] font-bold text-ink-900">Free</p>
            @else
                <span></span>
            @endif

            @if (method_exists($item, 'durationLabel') && $item->durationLabel())
                <span class="text-xs text-ink-500">{{ $item->durationLabel() }}</span>
            @endif
        </div>
    </div>
</article>
