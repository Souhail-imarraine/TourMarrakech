<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.detail :item="$tour" :breadcrumbs="$breadcrumbs" :related="$related">
        @php
            $locale = app()->getLocale();
            $included = $tour->getTranslation('included', $locale, true);
            $excluded = $tour->getTranslation('excluded', $locale, true);
        @endphp

        @if ($tour->stops->isNotEmpty())
            <section class="mt-10">
                <h2 class="text-2xl font-bold">Itinerary</h2>

                <ol class="mt-5 space-y-0">
                    @foreach ($tour->stops as $stop)
                        <li class="relative flex gap-4 pb-6 last:pb-0">
                            {{-- Connector line between stops, hidden on the last one. --}}
                            @unless ($loop->last)
                                <span class="absolute left-[15px] top-8 h-full w-px bg-ink-200" aria-hidden="true"></span>
                            @endunless

                            <span class="z-10 grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-500 text-xs font-bold text-white">
                                {{ $loop->iteration }}
                            </span>

                            <div class="min-w-0">
                                <h3 class="text-base font-semibold">
                                    @if ($stop->place)
                                        <a href="{{ $stop->place->url() }}" class="hover:text-brand-700">
                                            {{ $stop->getTranslation('title', $locale, true) }}
                                        </a>
                                    @else
                                        {{ $stop->getTranslation('title', $locale, true) }}
                                    @endif
                                </h3>

                                @if ($stop->duration_minutes)
                                    <p class="mt-0.5 text-xs text-ink-500">{{ $stop->duration_minutes }} min</p>
                                @endif

                                @php $stopText = $stop->getTranslation('description', $locale, true); @endphp
                                @if (is_string($stopText) && trim($stopText) !== '')
                                    <p class="mt-2 text-sm leading-7 text-ink-600">{{ $stopText }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if (is_array($included) && $included)
            <section class="mt-10 grid gap-8 sm:grid-cols-2">
                <div>
                    <h2 class="text-lg font-semibold">What's included</h2>
                    <ul class="mt-3 space-y-2 text-sm text-ink-600">
                        @foreach ($included as $line)
                            <li class="flex gap-2">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500" aria-hidden="true"></span>{{ $line }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if (is_array($excluded) && $excluded)
                    <div>
                        <h2 class="text-lg font-semibold">Not included</h2>
                        <ul class="mt-3 space-y-2 text-sm text-ink-600">
                            @foreach ($excluded as $line)
                                <li class="flex gap-2">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink-300" aria-hidden="true"></span>{{ $line }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @endif

        <x-slot:sidebar>
            <x-ui.fact-list :facts="[
                'From' => $tour->price_from ? '€'.(int) $tour->price_from : null,
                'Duration' => $tour->durationLabel(),
                'Type' => \Illuminate\Support\Str::headline($tour->tour_type),
                'Transport' => $tour->transport ? \Illuminate\Support\Str::headline($tour->transport) : null,
                'Departs' => $tour->departure_point,
                'Destination' => $tour->destination?->getTranslation('name', app()->getLocale(), true),
                'Hotel pickup' => $tour->has_hotel_pickup ? 'Included' : null,
                'Cancellation' => $tour->has_free_cancellation ? 'Free cancellation' : null,
            ]">
                @if ($tour->booking_url)
                    <a href="{{ $tour->booking_url }}" rel="nofollow sponsored noopener" target="_blank"
                       class="btn-primary mt-5 w-full">Check availability</a>
                @endif
            </x-ui.fact-list>
        </x-slot:sidebar>
    </x-content.detail>
</x-layouts.app>
