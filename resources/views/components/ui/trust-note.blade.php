@props(['item'])

@php
    $verified = $item->verified_at ?? null;
    $priceChecked = $item->price_checked_at ?? null;
    $source = $item->source ?? null;
    $sourceUrl = $item->source_url ?? null;
@endphp

@if ($verified || $priceChecked || $source)
    {{-- Provenance shown to the reader, not just stored (master prompt §27). Saying when
         a price was last checked is more honest than presenting it as permanently current. --}}
    <aside class="mt-8 rounded-xl border border-ink-100 bg-sand-50 p-4 text-xs leading-6 text-ink-600">
        <p class="font-semibold text-ink-800">How we verify this page</p>
        <ul class="mt-1 space-y-0.5">
            @if ($verified)
                <li>Details last verified {{ $verified->format('j F Y') }}.</li>
            @endif
            @if ($priceChecked)
                <li>Prices last checked {{ $priceChecked->format('j F Y') }} and may change.</li>
            @endif
            @if ($item->reviewed_by ?? null)
                <li>Reviewed by {{ $item->reviewed_by }}.</li>
            @endif
            @if ($source)
                <li>
                    Source:
                    @if ($sourceUrl)
                        <a href="{{ $sourceUrl }}" rel="nofollow noopener" target="_blank"
                           class="text-brand-700 underline">{{ $source }}</a>
                    @else
                        {{ $source }}
                    @endif
                </li>
            @endif
        </ul>
    </aside>
@endif
