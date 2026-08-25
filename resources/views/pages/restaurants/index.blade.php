<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.listing
        :items="$restaurants"
        heading="Where to Eat in Marrakech"
        intro="From Jemaa el-Fna street food to Medina rooftops and Gueliz dining rooms, with price ranges and whether you need to book."
        :breadcrumbs="$breadcrumbs"
        empty-message="No restaurants have been published yet." />
</x-layouts.app>
