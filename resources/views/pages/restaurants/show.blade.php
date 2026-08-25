<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.detail :item="$restaurant" :breadcrumbs="$breadcrumbs" :related="$related">
        @php $dishes = $restaurant->getTranslation('signature_dishes', app()->getLocale(), true); @endphp

        @if (is_array($dishes) && $dishes)
            <section class="mt-10">
                <h2 class="text-lg font-semibold">What to order</h2>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($dishes as $dish)
                        <li class="rounded-full bg-sand-100 px-3 py-1.5 text-sm text-ink-700">{{ $dish }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <x-slot:sidebar>
            <x-ui.fact-list :facts="[
                'Price range' => $restaurant->priceRangeSymbol(),
                'Cuisine' => $restaurant->cuisines ? implode(', ', $restaurant->cuisines) : null,
                'Neighbourhood' => $restaurant->location?->getTranslation('name', app()->getLocale(), true),
                'Address' => $restaurant->address,
                'Phone' => $restaurant->phone,
                'Terrace' => $restaurant->has_terrace ? 'Yes' : null,
                'Alcohol' => $restaurant->serves_alcohol ? 'Served' : null,
                'Booking' => $restaurant->accepts_reservations ? 'Recommended' : null,
            ]">
                @if ($restaurant->reservation_url)
                    <a href="{{ $restaurant->reservation_url }}" rel="nofollow noopener" target="_blank"
                       class="btn-primary mt-5 w-full">Reserve a table</a>
                @endif
            </x-ui.fact-list>
        </x-slot:sidebar>
    </x-content.detail>
</x-layouts.app>
