@props(['title', 'subtitle' => null, 'href' => null, 'linkLabel' => 'View all'])

<div {{ $attributes->merge(['class' => 'mb-6 flex items-end justify-between gap-4']) }}>
    <div>
        <h2 class="text-2xl font-bold sm:text-3xl">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-1 text-sm text-ink-500">{{ $subtitle }}</p>
        @endif
    </div>

    @if ($href)
        <a href="{{ $href }}" class="shrink-0 text-sm font-semibold text-brand-700 hover:text-brand-700">
            {{ $linkLabel }} <span aria-hidden="true">&rarr;</span>
        </a>
    @endif
</div>
