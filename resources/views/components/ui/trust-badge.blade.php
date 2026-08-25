@php
    /**
     * The hero trust badge from the mockup ("Trusted by 25,000+ travelers · 4.8 ★★★★★").
     *
     * The component is built to the mockup exactly, but the numbers are read from the
     * reviews table rather than written into the markup. Until real, verified reviews
     * exist this renders nothing at all — the platform does not invent social proof
     * (master prompt §12), and a hard-coded "25,000+ travelers" would be exactly that.
     *
     * Cached because it aggregates across every content type on the busiest page.
     */
    $stats = cache()->remember('trust-badge', 1800, function (): ?array {
        $verified = \App\Domain\Shared\Models\Review::query()->verified()->published();

        $count = (clone $verified)->count();

        if ($count === 0) {
            return null;
        }

        return [
            'count' => $count,
            'average' => round((float) (clone $verified)->avg('rating'), 1),
        ];
    });
@endphp

@if ($stats)
    <div {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 rounded-xl bg-white/95 px-4 py-3 shadow-lift backdrop-blur']) }}>
        <div class="flex -space-x-2" aria-hidden="true">
            @foreach (range(1, 3) as $i)
                <span class="grid h-8 w-8 place-items-center rounded-full border-2 border-white bg-sand-300 text-[11px] font-semibold text-ink-600">
                    {{ chr(64 + $i) }}
                </span>
            @endforeach
        </div>

        <div class="leading-tight">
            <p class="text-[11px] font-medium text-ink-600">
                Trusted by {{ number_format($stats['count']) }}+ travellers
            </p>
            <p class="flex items-center gap-1 text-xs font-bold text-ink-900">
                {{ number_format($stats['average'], 1) }}
                <span class="flex text-brand-500" aria-label="{{ $stats['average'] }} out of 5">
                    @for ($star = 1; $star <= 5; $star++)
                        <svg class="h-3 w-3" viewBox="0 0 20 20"
                             fill="{{ $star <= round($stats['average']) ? 'currentColor' : 'none' }}"
                             stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="m10 2 2.4 5 5.6.8-4 3.9 1 5.5-5-2.6-5 2.6 1-5.5-4-3.9 5.6-.8L10 2Z"/>
                        </svg>
                    @endfor
                </span>
            </p>
        </div>
    </div>
@endif
