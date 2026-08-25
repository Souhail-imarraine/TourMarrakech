<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.listing
        :items="$tours"
        :heading="$heading"
        intro="Day trips and longer excursions leaving Marrakech, with realistic durations, what is included and indicative prices."
        :breadcrumbs="$breadcrumbs"
        empty-message="No tours have been published yet." />
</x-layouts.app>
