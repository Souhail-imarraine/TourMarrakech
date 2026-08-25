<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.detail :item="$activity" :breadcrumbs="$breadcrumbs" :related="$related">
        @php
            $locale = app()->getLocale();
            $included = $activity->getTranslation('included', $locale, true);
            $excluded = $activity->getTranslation('excluded', $locale, true);
            $tips = $activity->getTranslation('best_time_to_visit', $locale, true);
        @endphp

        @if (is_array($included) && $included)
            <section class="mt-10 grid gap-8 sm:grid-cols-2">
                <div>
                    <h2 class="text-lg font-semibold">What's included</h2>
                    <ul class="mt-3 space-y-2 text-sm text-ink-600">
                        @foreach ($included as $line)
                            <li class="flex gap-2">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500" aria-hidden="true"></span>
                                {{ $line }}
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
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink-300" aria-hidden="true"></span>
                                    {{ $line }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @endif

        @if (is_string($tips) && trim($tips) !== '')
            <section class="mt-10 rounded-xl bg-sand-100 p-5">
                <h2 class="text-lg font-semibold">Best time to go</h2>
                <p class="mt-2 text-sm leading-7 text-ink-700">{{ $tips }}</p>
            </section>
        @endif

        <x-slot:sidebar>
            <x-ui.fact-list :facts="[
                'From' => $activity->price_from ? '€'.(int) $activity->price_from : null,
                'Duration' => $activity->durationLabel(),
                'Difficulty' => $activity->difficulty ? \Illuminate\Support\Str::headline($activity->difficulty) : null,
                'Minimum age' => $activity->minimum_age,
                'Neighbourhood' => $activity->location?->getTranslation('name', app()->getLocale(), true),
            ]">
                @if ($activity->booking_url)
                    <a href="{{ $activity->booking_url }}" rel="nofollow sponsored noopener" target="_blank"
                       class="btn-primary mt-5 w-full">
                        Check availability
                    </a>
                    <p class="mt-2 text-center text-[11px] text-ink-400">
                        Opens the provider's site in a new tab.
                    </p>
                @endif
            </x-ui.fact-list>
        </x-slot:sidebar>
    </x-content.detail>
</x-layouts.app>
