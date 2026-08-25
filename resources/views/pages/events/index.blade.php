<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.listing
        :items="$events"
        heading="Events &amp; Festivals in Marrakech"
        intro="What is on while you are in town — festivals, exhibitions and cultural events, with dates and venues."
        :breadcrumbs="$breadcrumbs"
        empty-message="No upcoming events are listed at the moment." />
</x-layouts.app>
