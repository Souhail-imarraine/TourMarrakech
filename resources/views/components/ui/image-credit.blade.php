@props(['path' => null])

@php
    $credit = \App\Domain\Shared\Models\ImageCredit::forPath($path);
@endphp

{{--
    Rendered only when the licence actually obliges it. For CC BY and CC BY-SA the visible
    credit is a condition of use, not a courtesy — an image shown without it is one we are
    not entitled to display. CC0 and public-domain files carry a stored credit but need no
    visible line, so they do not clutter the page.
--}}
@if ($credit?->requires_attribution)
    <p {{ $attributes->merge(['class' => 'mt-2 text-[11px] text-ink-500']) }}>
        Photo:
        @if ($credit->source_url)
            <a href="{{ $credit->source_url }}" rel="noopener nofollow" target="_blank" class="underline hover:text-ink-600">
                {{ $credit->title ?: 'Wikimedia Commons' }}
            </a>
        @else
            {{ $credit->title ?: 'Wikimedia Commons' }}
        @endif

        @if ($credit->author)
            by {{ $credit->author }}
        @endif

        @if ($credit->licence)
            @if ($credit->licence_url)
                (<a href="{{ $credit->licence_url }}" rel="noopener nofollow license" target="_blank"
                    class="underline hover:text-ink-600">{{ $credit->licence }}</a>)
            @else
                ({{ $credit->licence }})
            @endif
        @endif
    </p>
@endif
