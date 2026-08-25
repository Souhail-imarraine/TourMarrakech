<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.listing
        :items="$accommodations"
        :heading="$heading"
        intro="Where to stay, and which neighbourhood suits which kind of trip. Nightly rates are indicative and vary sharply by season."
        :breadcrumbs="$breadcrumbs"
        empty-message="No places to stay have been published yet." />
</x-layouts.app>
