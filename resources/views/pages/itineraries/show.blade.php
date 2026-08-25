<x-layouts.app :seo="$seo" :schema="$schema">
    @php
        $locale = app()->getLocale();
        $body = $itinerary->getTranslation('description', $locale, true);
        $excerpt = $itinerary->getTranslation('excerpt', $locale, true);
    @endphp

    <article class="container-page py-8">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="max-w-3xl">
            <span class="badge bg-brand-50 text-brand-700">{{ $itinerary->durationLabel() }}</span>
            <h1 class="mt-3 text-3xl font-bold leading-tight sm:text-4xl">{{ $itinerary->translatedTitle() }}</h1>

            @if (is_string($excerpt) && $excerpt !== '')
                <p class="mt-3 text-lg leading-8 text-ink-600">{{ $excerpt }}</p>
            @endif

            {{-- The summary a reader actually needs before committing to a plan. Both
                 figures are computed from the linked content, so they cannot contradict
                 the prices and durations on the pages below. --}}
            <dl class="mt-5 flex flex-wrap gap-x-8 gap-y-3 rounded-xl border border-ink-100 bg-sand-50 p-4 text-sm">
                <div>
                    <dt class="text-xs text-ink-500">Length</dt>
                    <dd class="font-semibold text-ink-900">{{ $itinerary->durationLabel() }}</dd>
                </div>
                @if ($itinerary->dailyHours())
                    <div>
                        <dt class="text-xs text-ink-500">Pace</dt>
                        <dd class="font-semibold text-ink-900">~{{ $itinerary->dailyHours() }} hours a day</dd>
                    </div>
                @endif
                @if ($itinerary->estimated_cost)
                    <div>
                        <dt class="text-xs text-ink-500">Estimated cost</dt>
                        <dd class="font-semibold text-ink-900">
                            ~€{{ (int) $itinerary->estimated_cost }}
                            <span class="font-normal text-ink-500">per person, entries &amp; activities</span>
                        </dd>
                    </div>
                @endif
            </dl>
        </header>

        @if ($itinerary->featuredImageUrl('large'))
            <figure class="mt-6">
                <div class="overflow-hidden rounded-2xl bg-sand-200">
                    <img src="{{ $itinerary->featuredImageUrl('large') }}" alt="{{ $itinerary->translatedTitle() }}"
                         fetchpriority="high" decoding="async" class="aspect-[16/9] w-full object-cover">
                </div>
                <figcaption><x-ui.image-credit :path="$itinerary->featured_image" /></figcaption>
            </figure>
        @endif

        <div class="mt-10 grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="min-w-0">
                @if ($body)
                    <div class="prose-article max-w-3xl">{!! $body !!}</div>
                @endif

                {{-- The plan itself. Every step that maps to real content is a link, which
                     is both useful to the reader and the internal-linking structure of §13. --}}
                @foreach ($days as $day => $items)
                    <section class="mt-10" aria-labelledby="day-{{ $day }}">
                        <h2 id="day-{{ $day }}" class="text-2xl font-bold">
                            Day {{ $day }}
                        </h2>

                        <ol class="mt-5 space-y-0">
                            @foreach ($items as $item)
                                <li class="relative flex gap-4 pb-6 last:pb-0">
                                    @unless ($loop->last)
                                        <span class="absolute left-[15px] top-9 h-full w-px bg-ink-200" aria-hidden="true"></span>
                                    @endunless

                                    <span class="z-10 grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-500 text-xs font-bold text-white">
                                        {{ $loop->iteration }}
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-base font-semibold">
                                            @if ($item->url())
                                                <a href="{{ $item->url() }}" class="hover:text-brand-700">{{ $item->label() }}</a>
                                            @else
                                                {{ $item->label() }}
                                            @endif
                                        </h3>

                                        <p class="mt-0.5 flex flex-wrap items-center gap-x-3 text-xs text-ink-500">
                                            @if ($item->start_time)
                                                <span>{{ \Illuminate\Support\Carbon::parse($item->start_time)->format('H:i') }}</span>
                                            @endif
                                            @if ($item->effectiveDuration())
                                                <span>{{ $item->effectiveDuration() }} min</span>
                                            @endif
                                            @if ($item->effectiveCost() > 0)
                                                <span>~€{{ round($item->effectiveCost()) }}</span>
                                            @endif
                                        </p>

                                        @php $notes = $item->getTranslation('notes', $locale, true); @endphp
                                        @if (is_string($notes) && trim($notes) !== '')
                                            <p class="mt-2 text-sm leading-7 text-ink-600">{{ $notes }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endforeach

                <x-ui.trust-note :item="$itinerary" />
            </div>

            <aside class="lg:sticky lg:top-28 lg:self-start">
                @if ($mapPoints !== [])
                    <div class="overflow-hidden rounded-xl border border-ink-100 bg-sand-100" x-data="lazyBlock">
                        <div x-show="ready" x-cloak
                             x-init="$watch('ready', v => v && window.initMarrakechMap($refs.map, @js($mapPoints)))"
                             class="h-[280px] w-full">
                            <div x-ref="map" class="h-full w-full"></div>
                        </div>
                        <div x-show="!ready" class="grid h-[280px] place-items-center text-sm text-ink-500">Loading map…</div>
                    </div>
                    <p class="mt-2 text-xs text-ink-500">The route, in order. Map data &copy; OpenStreetMap contributors.</p>
                @endif

                <a href="{{ route('itineraries.index') }}" class="btn-secondary mt-5 w-full">All itineraries</a>
            </aside>
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-16" aria-labelledby="related-heading">
                <h2 id="related-heading" class="mb-6 text-2xl font-bold">You might also like</h2>
                <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($related as $relatedItem)
                        <li>
                            @if ($relatedItem instanceof \App\Domain\Blog\Models\Post)
                                <x-ui.post-card :post="$relatedItem" />
                            @else
                                <x-ui.card :item="$relatedItem" class="h-full" />
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </article>
</x-layouts.app>
