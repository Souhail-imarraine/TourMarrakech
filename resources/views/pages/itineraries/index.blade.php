<x-layouts.app :seo="$seo" :schema="$schema">
    <div class="container-page py-10">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="max-w-3xl">
            <h1 class="text-3xl font-bold sm:text-4xl">Marrakech Itineraries</h1>
            <p class="mt-3 text-base leading-7 text-ink-600">
                Day-by-day plans built from places on this site, with realistic timings and
                honest cost estimates. Every stop links through to its full details.
            </p>
        </header>

        @if ($itineraries->isEmpty())
            <p class="mt-10 rounded-xl border border-dashed border-ink-200 p-8 text-center text-sm text-ink-500">
                Itineraries are being written.
            </p>
        @else
            <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($itineraries as $itinerary)
                    <li>
                        <article class="card group relative flex h-full flex-col">
                            <div class="relative aspect-[16/10] overflow-hidden bg-sand-200">
                                @if ($itinerary->featuredImageUrl('medium'))
                                    <img src="{{ $itinerary->featuredImageUrl('medium') }}" alt="" loading="lazy" decoding="async"
                                         class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                @endif
                                <span class="badge absolute left-3 top-3 bg-brand-700 text-white">
                                    {{ $itinerary->durationLabel() }}
                                </span>
                            </div>

                            <div class="flex flex-1 flex-col p-5">
                                <h2 class="text-base font-semibold leading-snug">
                                    <a href="{{ $itinerary->url() }}" class="after:absolute after:inset-0 hover:text-brand-700">
                                        {{ $itinerary->translatedTitle() }}
                                    </a>
                                </h2>

                                @php $excerpt = $itinerary->getTranslation('excerpt', app()->getLocale(), true); @endphp
                                @if (is_string($excerpt) && $excerpt !== '')
                                    <p class="mt-2 line-clamp-3 text-sm leading-6 text-ink-600">{{ $excerpt }}</p>
                                @endif

                                <dl class="mt-auto flex flex-wrap gap-x-4 gap-y-1 pt-4 text-xs text-ink-500">
                                    @if ($itinerary->dailyHours())
                                        <div><dt class="inline">Pace:</dt> <dd class="inline font-medium text-ink-800">~{{ $itinerary->dailyHours() }}h/day</dd></div>
                                    @endif
                                    @if ($itinerary->estimated_cost)
                                        <div><dt class="inline">From:</dt> <dd class="inline font-medium text-ink-800">€{{ (int) $itinerary->estimated_cost }}</dd></div>
                                    @endif
                                </dl>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
