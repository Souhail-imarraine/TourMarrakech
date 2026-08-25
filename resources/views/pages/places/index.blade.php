<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.listing
        :items="$places"
        heading="Places to Visit in Marrakech"
        intro="Palaces, gardens, museums and squares — with current admission prices, opening hours and how long to allow for each."
        :breadcrumbs="$breadcrumbs"
        empty-message="No places have been published yet." />
</x-layouts.app>
