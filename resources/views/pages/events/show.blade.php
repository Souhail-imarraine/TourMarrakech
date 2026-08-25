<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.detail :item="$event" :breadcrumbs="$breadcrumbs" :related="$related">
        <x-slot:sidebar>
            <x-ui.fact-list :facts="[
                'Starts' => $event->starts_at?->format('j F Y'),
                'Ends' => $event->ends_at?->format('j F Y'),
                'Venue' => $event->venue,
                'Organiser' => $event->organizer,
                'Price' => $event->is_free ? 'Free' : ($event->price_from ? '€'.(int) $event->price_from : null),
                'Neighbourhood' => $event->location?->getTranslation('name', app()->getLocale(), true),
            ]" title="Event details">
                @if ($event->ticket_url)
                    <a href="{{ $event->ticket_url }}" rel="nofollow noopener" target="_blank"
                       class="btn-primary mt-5 w-full">Tickets &amp; details</a>
                @endif
            </x-ui.fact-list>
        </x-slot:sidebar>
    </x-content.detail>
</x-layouts.app>
