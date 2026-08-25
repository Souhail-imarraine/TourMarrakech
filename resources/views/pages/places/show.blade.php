<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.detail :item="$place" :breadcrumbs="$breadcrumbs" :related="$related">
        @php
            $locale = app()->getLocale();
            $history = $place->getTranslation('history', $locale, true);
            $tips = $place->getTranslation('visitor_tips', $locale, true);
            $access = $place->getTranslation('accessibility', $locale, true);
        @endphp

        @if (is_string($history) && trim($history) !== '')
            <section class="mt-10">
                <h2 class="text-2xl font-bold">History</h2>
                <div class="prose-article mt-3">{!! $history !!}</div>
            </section>
        @endif

        @if (is_string($tips) && trim($tips) !== '')
            <section class="mt-10 rounded-xl bg-sand-100 p-5">
                <h2 class="text-lg font-semibold">Visitor tips</h2>
                <div class="prose-article mt-2 text-[15px]">{!! $tips !!}</div>
            </section>
        @endif

        @if (is_string($access) && trim($access) !== '')
            <section class="mt-10">
                <h2 class="text-lg font-semibold">Accessibility</h2>
                <p class="mt-2 text-sm leading-7 text-ink-600">{{ $access }}</p>
            </section>
        @endif

        @if ($nearby->isNotEmpty())
            <section class="mt-12">
                <h2 class="text-2xl font-bold">Nearby</h2>
                <p class="mt-1 text-sm text-ink-500">Within a short walk.</p>
                <ul class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($nearby as $neighbour)
                        <li><x-ui.card :item="$neighbour" class="h-full" /></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <x-slot:sidebar>
            <x-ui.fact-list :facts="[
                'Admission' => $place->admission_price !== null
                    ? ($place->admission_price > 0 ? $place->admission_currency.' '.(int) $place->admission_price : 'Free')
                    : null,
                'Allow' => $place->suggested_duration_minutes ? $place->suggested_duration_minutes.' min' : null,
                'Type' => \Illuminate\Support\Str::headline($place->place_type),
                'Neighbourhood' => $place->location?->getTranslation('name', app()->getLocale(), true),
                'Address' => $place->address,
            ]">
                @if ($place->hasCoordinates())
                    <a href="https://www.openstreetmap.org/?mlat={{ $place->latitude }}&mlon={{ $place->longitude }}#map=17/{{ $place->latitude }}/{{ $place->longitude }}"
                       rel="noopener" target="_blank" class="btn-secondary mt-5 w-full">
                        Open in maps
                    </a>
                @endif
            </x-ui.fact-list>

            @if ($place->opening_hours)
                <div class="mt-5 rounded-xl border border-ink-100 bg-white p-5 shadow-card">
                    <h2 class="text-sm font-semibold text-ink-900">Opening hours</h2>
                    <dl class="mt-3 space-y-1.5 text-sm">
                        @foreach ($place->opening_hours as $day => $hours)
                            <div class="flex justify-between gap-4">
                                <dt class="text-ink-500">{{ \Illuminate\Support\Str::headline($day) }}</dt>
                                <dd class="font-medium text-ink-800">{{ $hours }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </x-slot:sidebar>
    </x-content.detail>
</x-layouts.app>
