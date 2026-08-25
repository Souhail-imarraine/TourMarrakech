<x-layouts.app :seo="$seo" :schema="$schema" :noindex="$noindex">
    @php
        $typeLabels = [
            'activity' => 'Activities', 'place' => 'Places', 'tour' => 'Tours',
            'restaurant' => 'Restaurants', 'accommodation' => 'Riads & hotels',
            'event' => 'Events', 'post' => 'Guides',
        ];

        // Preserves the current query when toggling a single facet.
        $withFilter = fn (array $overrides): string => route('search', array_filter(array_merge([
            'q' => $term ?: null,
            'type' => $type,
            'location' => $filters['location'] ?? null,
            'date' => $filters['date'] ?? null,
            'audience' => $filters['audience'] ?? null,
            'max_price' => $filters['max_price'] ?? null,
        ], $overrides), fn ($v) => $v !== null && $v !== ''));
    @endphp

    <div class="container-page py-10">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <h1 class="text-3xl font-bold">Search</h1>

        <form method="GET" action="{{ route('search') }}"
              class="mt-6 grid gap-1 rounded-xl border border-ink-100 bg-white p-2 shadow-card sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_auto]">
            <div class="flex items-center gap-2 px-3">
                <label for="q" class="sr-only">Search</label>
                <input id="q" type="search" name="q" value="{{ $term }}" placeholder="Search activities, places, guides…"
                       class="w-full border-0 py-3 text-sm focus:outline-none">
            </div>

            <div class="flex items-center border-ink-100 px-3 lg:border-l">
                <label for="type" class="sr-only">Type</label>
                <select id="type" name="type" class="w-full border-0 bg-transparent py-3 text-sm focus:outline-none">
                    <option value="">Everything</option>
                    @foreach ($typeLabels as $value => $label)
                        <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center border-ink-100 px-3 lg:border-l">
                <label for="location" class="sr-only">Location</label>
                <select id="location" name="location" class="w-full border-0 bg-transparent py-3 text-sm focus:outline-none">
                    <option value="">Any location</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->slug }}" @selected(($filters['location'] ?? null) === $location->slug)>
                            {{ $location->getTranslation('name', app()->getLocale(), true) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-primary">Search</button>
        </form>

        {{-- Facets. Counts come from the result set already loaded, so they cost no extra
             queries, and each is a plain link so the filtered view stays shareable. --}}
        @if ($results->isNotEmpty())
            <div class="mt-6 space-y-3">
                <ul class="flex flex-wrap gap-2">
                    <li>
                        <a href="{{ $withFilter(['type' => null]) }}" @class(['chip', 'chip-active' => $type === null])>
                            All <span class="text-[10px] opacity-70">{{ $results->count() }}</span>
                        </a>
                    </li>
                    @foreach ($counts as $countType => $count)
                        <li>
                            <a href="{{ $withFilter(['type' => $countType]) }}"
                               @class(['chip', 'chip-active' => $type === $countType])>
                                {{ $typeLabels[$countType] ?? \Illuminate\Support\Str::headline($countType) }}
                                <span class="text-[10px] opacity-70">{{ $count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <ul class="flex flex-wrap gap-2">
                    @foreach (['families' => 'With kids', 'couples' => 'Couples', 'luxury' => 'Luxury', 'free' => 'Free'] as $key => $label)
                        <li>
                            <a href="{{ $withFilter(['audience' => ($filters['audience'] ?? null) === $key ? null : $key]) }}"
                               @class(['chip', 'chip-active' => ($filters['audience'] ?? null) === $key])>{{ $label }}</a>
                        </li>
                    @endforeach

                    @foreach ([25 => 'Under €25', 50 => 'Under €50', 100 => 'Under €100'] as $price => $label)
                        <li>
                            <a href="{{ $withFilter(['max_price' => (int) ($filters['max_price'] ?? 0) === $price ? null : $price]) }}"
                               @class(['chip', 'chip-active' => (int) ($filters['max_price'] ?? 0) === $price])>{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($term === '' && collect($filters)->filter()->isEmpty())
            <p class="mt-10 text-sm text-ink-500">Enter a search term, or pick a filter to browse.</p>
        @elseif ($results->isEmpty())
            <div class="mt-10 rounded-xl border border-dashed border-ink-200 p-8 text-center">
                <p class="text-sm text-ink-600">
                    Nothing matched @if ($term)“<span class="font-semibold">{{ $term }}</span>”@else those filters @endif.
                </p>
                <p class="mt-2 text-sm text-ink-500">
                    Try a broader term, or browse
                    <a href="{{ route('activities.index') }}" class="text-brand-700 underline">things to do</a>.
                </p>
            </div>
        @else
            <p class="mt-8 text-sm text-ink-500">
                {{ $results->count() }} {{ \Illuminate\Support\Str::plural('result', $results->count()) }}
            </p>

            <ul class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($results as $result)
                    <li>
                        @if ($result instanceof \App\Domain\Blog\Models\Post)
                            <x-ui.post-card :post="$result" />
                        @else
                            <x-ui.card :item="$result" class="h-full" />
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
