<x-layouts.app :seo="$seo" :schema="$schema">
    @php
        $typeLabels = [
            'activity' => 'Activities', 'place' => 'Places', 'restaurant' => 'Restaurants',
            'accommodation' => 'Riads & hotels', 'tour' => 'Tours', 'event' => 'Events',
        ];
    @endphp

    <div class="container-page py-8">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="max-w-3xl">
            <h1 class="text-3xl font-bold sm:text-4xl">Marrakech Map</h1>
            <p class="mt-3 text-base leading-7 text-ink-600">
                Everything worth finding, plotted. Filter by what you are looking for or by
                neighbourhood — the filters are part of the URL, so you can share the view.
            </p>
        </header>

        {{-- Filters are links, not JavaScript toggles: they work without JS, they are
             crawlable, and each combination is a shareable URL. --}}
        <div class="mt-6 space-y-3">
            <ul class="flex flex-wrap gap-2">
                <li>
                    <a href="{{ route('map', array_filter(['location' => $activeLocation])) }}"
                       @class(['chip', 'chip-active' => $activeType === null])>All</a>
                </li>
                @foreach ($types as $type)
                    <li>
                        <a href="{{ route('map', array_filter(['type' => $type, 'location' => $activeLocation])) }}"
                           @class(['chip', 'chip-active' => $activeType === $type])>
                            <span class="h-2 w-2 rounded-full" style="background-color: {{ $colours[$type] }}"></span>
                            {{ $typeLabels[$type] ?? \Illuminate\Support\Str::headline($type) }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <ul class="flex flex-wrap gap-2">
                <li>
                    <a href="{{ route('map', array_filter(['type' => $activeType])) }}"
                       @class(['chip', 'chip-active' => $activeLocation === null])>Anywhere</a>
                </li>
                @foreach ($locations as $location)
                    <li>
                        <a href="{{ route('map', array_filter(['type' => $activeType, 'location' => $location->slug])) }}"
                           @class(['chip', 'chip-active' => $activeLocation === $location->slug])>
                            {{ $location->getTranslation('name', app()->getLocale(), true) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- The map and its data are both loaded after first paint. --}}
        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]"
             x-data="mapPage(@js(route('map.points', array_filter(['type' => $activeType, 'location' => $activeLocation]))), @js($centre))">

            <div class="overflow-hidden rounded-xl border border-ink-100 bg-sand-100">
                <div x-ref="map" class="h-[520px] w-full lg:h-[640px]"></div>
            </div>

            <aside class="lg:h-[640px] lg:overflow-y-auto">
                <p class="mb-3 text-sm text-ink-500">
                    <span x-text="points.length">0</span> results
                </p>

                <template x-if="loading">
                    <p class="rounded-xl border border-dashed border-ink-200 p-6 text-center text-sm text-ink-500">
                        Loading places…
                    </p>
                </template>

                <ul class="space-y-2">
                    <template x-for="point in points" :key="point.url">
                        <li>
                            <a :href="point.url"
                               @mouseenter="highlight(point)"
                               class="flex gap-3 rounded-xl border border-ink-100 bg-white p-2.5 transition hover:border-brand-300 hover:shadow-card">
                                <span class="h-14 w-16 shrink-0 overflow-hidden rounded-lg bg-sand-200">
                                    <template x-if="point.image">
                                        <img :src="point.image" alt="" loading="lazy" class="h-full w-full object-cover">
                                    </template>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-1.5">
                                        <span class="h-2 w-2 shrink-0 rounded-full" :style="`background-color: ${point.colour}`"></span>
                                        <span class="truncate text-sm font-semibold text-ink-900" x-text="point.title"></span>
                                    </span>
                                    <span class="mt-0.5 block truncate text-xs text-ink-500" x-text="point.subtitle"></span>
                                    {{-- Honest about precision: some pins mark the area, not the door. --}}
                                    <template x-if="point.approximate">
                                        <span class="mt-0.5 block text-[10px] text-ink-400">Approximate location</span>
                                    </template>
                                </span>
                            </a>
                        </li>
                    </template>
                </ul>

                <template x-if="!loading && points.length === 0">
                    <p class="rounded-xl border border-dashed border-ink-200 p-6 text-center text-sm text-ink-500">
                        Nothing mapped for this filter yet.
                    </p>
                </template>
            </aside>
        </div>

        <p class="mt-3 text-xs text-ink-500">Map data &copy; OpenStreetMap contributors.</p>
    </div>
</x-layouts.app>
