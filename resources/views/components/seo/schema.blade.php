@props(['schema'])

@if (! empty($schema['@graph']))
    {{-- JSON_UNESCAPED_SLASHES/UNICODE keep URLs and Arabic place names readable in the
         source; the LD+JSON script type means the content is data, not executable. --}}
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
@endif
