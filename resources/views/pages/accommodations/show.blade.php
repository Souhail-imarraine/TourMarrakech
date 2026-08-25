<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.detail :item="$accommodation" :breadcrumbs="$breadcrumbs" :related="$related">
        @if ($accommodation->amenities)
            <section class="mt-10">
                <h2 class="text-lg font-semibold">Amenities</h2>
                <ul class="mt-3 grid gap-2 text-sm text-ink-600 sm:grid-cols-2">
                    @foreach ($accommodation->amenities as $amenity)
                        <li class="flex gap-2">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500" aria-hidden="true"></span>{{ $amenity }}
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <x-slot:sidebar>
            <x-ui.fact-list :facts="[
                'From' => $accommodation->price_per_night_from
                    ? '€'.(int) $accommodation->price_per_night_from.' <span class=\'text-ink-400 font-normal\'>/ night</span>'
                    : null,
                'Type' => $accommodation->typeLabel(),
                'Rooms' => $accommodation->room_count,
                'Neighbourhood' => $accommodation->location?->getTranslation('name', app()->getLocale(), true),
                'Check-in' => $accommodation->check_in_from,
                'Check-out' => $accommodation->check_out_until,
            ]">
                @if ($accommodation->booking_url)
                    <a href="{{ $accommodation->booking_url }}" rel="nofollow sponsored noopener" target="_blank"
                       class="btn-primary mt-5 w-full">Check rates</a>
                @endif
            </x-ui.fact-list>
        </x-slot:sidebar>
    </x-content.detail>
</x-layouts.app>
