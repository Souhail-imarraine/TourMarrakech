@php
    // One definition of the hero sources, shared by the preload hint and the <img> so the
    // two can never drift apart — a preload that does not match the element it is meant
    // for is a wasted download, not an optimisation.
    $heroExists = file_exists(public_path('images/photos/baground-1766.webp'));

    $heroSrcset = collect([640, 960, 1280, 1766])
        ->map(fn (int $width): string => asset("images/photos/baground-{$width}.webp")." {$width}w")
        ->implode(', ');
@endphp

<x-layouts.app
    :seo="$seo"
    :schema="$schema"
    :hero-preload="$heroExists ? [
        'srcset' => $heroSrcset,
        'sizes' => '100vw',
        'fallback' => asset('images/photos/baground-1280.webp'),
    ] : null">
    {{-- ==================== HERO ==================== --}}
    <section class="relative isolate overflow-hidden bg-ink-900">
        {{--
            The hero photograph is the LCP element of the busiest page, so it is the one
            image on the site worth this much care:

            • srcset lets a phone download 42KB instead of 247KB — the largest single
              performance win available here.
            • fetchpriority="high" and no lazy loading, because this *is* the LCP element;
              deferring it would delay the metric it defines.
            • width/height are set so the browser reserves the space before the bytes
              arrive, which keeps CLS at 0.
            • It is decorative in the accessibility sense — the h1 beside it carries the
              meaning — but the alt still describes it, because this is a real photograph
              of a real place and image search is a genuine traffic source.

            Variants are produced by `php artisan images:variants`. AVIF is deliberately
            absent: GD's encoder produced files *larger* than WebP at every width here.
        --}}
        @if ($heroExists)
            <img src="{{ asset('images/photos/baground-1280.webp') }}"
                 srcset="{{ $heroSrcset }}"
                 sizes="100vw"
                 width="1766" height="891"
                 alt="Jemaa el-Fna square in Marrakech at dusk, food stalls lit up beneath the Koutoubia minaret"
                 fetchpriority="high" decoding="async"
                 class="absolute inset-0 -z-10 h-full w-full object-cover">
        @else
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-[#8c3d12] via-[#c4551d] to-[#1b2a3d]" aria-hidden="true"></div>
            <div class="absolute inset-0 -z-10 opacity-25" aria-hidden="true"
                 style="background-image:radial-gradient(circle at 20% 30%, rgba(255,190,120,.55), transparent 45%),
                        radial-gradient(circle at 80% 15%, rgba(255,140,60,.45), transparent 40%);"></div>
        @endif

        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink-950/80 via-ink-950/40 to-ink-950/50" aria-hidden="true"></div>

        <div class="container-page pb-10 pt-20 sm:pt-28">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-start lg:justify-between">
                <div class="max-w-2xl">
                    <h1 class="font-display text-4xl font-bold leading-[1.08] text-white sm:text-5xl lg:text-[3.5rem]">
                        Discover the Magic<br>of Marrakech
                    </h1>
                    <p class="mt-5 max-w-lg text-base leading-7 text-white/85">
                        Explore the best activities, places, tours and hidden gems.
                        Live authentic experiences in the Red City.
                    </p>
                </div>

                {{-- Renders only once real verified reviews exist. --}}
                <x-ui.trust-badge class="shrink-0" />
            </div>
        </div>

        {{-- Search. Every field is a filter that genuinely works: query, category,
             neighbourhood, and a date that narrows events and seasonal content. A booking
             date picker is deliberately absent — there is no availability data behind it,
             and a control that silently does nothing is worse than its absence. --}}
        <div class="container-page pb-14">
            <form method="GET" action="{{ route('search') }}"
                  class="grid gap-1 rounded-xl bg-white p-2 shadow-lift sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr_auto]">
                <div class="flex items-center gap-2 px-3">
                    <svg class="h-5 w-5 shrink-0 text-ink-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5" stroke-linecap="round"/>
                    </svg>
                    <label for="hero-q" class="sr-only">Search activities and places</label>
                    <input id="hero-q" type="search" name="q" placeholder="Search for activities, places…"
                           class="w-full border-0 py-3 text-sm text-ink-800 placeholder:text-ink-500 focus:outline-none">
                </div>

                <div class="flex items-center gap-2 border-ink-100 px-3 lg:border-l">
                    <svg class="h-5 w-5 shrink-0 text-ink-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="4" y="4" width="6.5" height="6.5" rx="1.4"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.4"/>
                        <rect x="4" y="13.5" width="6.5" height="6.5" rx="1.4"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.4"/>
                    </svg>
                    <label for="hero-type" class="sr-only">Category</label>
                    <select id="hero-type" name="type" class="w-full border-0 bg-transparent py-3 text-sm text-ink-700 focus:outline-none">
                        <option value="">All Categories</option>
                        <option value="activity">Activities</option>
                        <option value="place">Places</option>
                        <option value="tour">Tours</option>
                        <option value="restaurant">Restaurants</option>
                        <option value="accommodation">Riads &amp; hotels</option>
                        <option value="event">Events</option>
                        <option value="post">Guides</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 border-ink-100 px-3 lg:border-l">
                    <svg class="h-5 w-5 shrink-0 text-ink-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 21s-6.5-5.6-6.5-10a6.5 6.5 0 1 1 13 0c0 4.4-6.5 10-6.5 10Z" stroke-linejoin="round"/>
                        <circle cx="12" cy="11" r="2.3"/>
                    </svg>
                    <label for="hero-location" class="sr-only">Location</label>
                    <select id="hero-location" name="location" class="w-full border-0 bg-transparent py-3 text-sm text-ink-700 focus:outline-none">
                        <option value="">Any Location</option>
                        @foreach ($searchLocations as $searchLocation)
                            <option value="{{ $searchLocation->slug }}">
                                {{ $searchLocation->getTranslation('name', app()->getLocale(), true) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2 border-ink-100 px-3 lg:border-l">
                    <svg class="h-5 w-5 shrink-0 text-ink-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="4" y="5.5" width="16" height="15" rx="2"/>
                        <path d="M4 10h16M9 3.5v4M15 3.5v4" stroke-linecap="round"/>
                    </svg>
                    <label for="hero-date" class="sr-only">Date of visit</label>
                    <input id="hero-date" type="date" name="date" aria-describedby="hero-date-hint"
                           class="w-full border-0 bg-transparent py-3 text-sm text-ink-700 focus:outline-none">
                    <span id="hero-date-hint" class="sr-only">Filters events happening on this date.</span>
                </div>

                <button type="submit" class="btn-primary">Explore Now</button>
            </form>
        </div>
    </section>

    {{-- ==================== CATEGORY STRIP ==================== --}}
    @if ($categories->isNotEmpty())
        <section class="relative z-10 -mt-6 bg-transparent" aria-label="Browse by category">
            <div class="container-page">
                <div class="rounded-xl bg-white px-4 py-5 shadow-card">
                    <ul class="rail lg:grid lg:grid-cols-10 lg:gap-2">
                        @foreach ($categories as $category)
                            <li class="w-24 lg:w-auto">
                                <a href="{{ route('activities.category', $category->slug) }}"
                                   class="group flex flex-col items-center gap-2 text-center">
                                    <span class="grid h-14 w-14 place-items-center rounded-full transition group-hover:scale-105"
                                          style="background-color: {{ $category->accent_colour ?? '#ef7c33' }}1a;
                                                 color: {{ $category->accent_colour ?? '#ef7c33' }}">
                                        <x-ui.category-icon :name="$category->icon ?? 'all'" />
                                    </span>
                                    <span class="text-xs font-medium leading-tight text-ink-700 group-hover:text-brand-700">
                                        {{ $category->getTranslation('name', app()->getLocale(), true) }}
                                    </span>
                                </a>
                            </li>
                        @endforeach

                        <li class="w-24 lg:w-auto">
                            <a href="{{ route('activities.index') }}" class="group flex flex-col items-center gap-2 text-center">
                                <span class="grid h-14 w-14 place-items-center rounded-full bg-sand-200 text-ink-600 transition group-hover:scale-105">
                                    <x-ui.category-icon name="all" />
                                </span>
                                <span class="text-xs font-medium leading-tight text-ink-700 group-hover:text-brand-700">
                                    All Categories
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </section>
    @endif

    {{-- ==================== POPULAR ACTIVITIES ==================== --}}
    @if ($activities->isNotEmpty())
        <section class="container-page py-14" x-data="rail">
            <x-ui.section-heading
                title="Popular Activities"
                subtitle="Hand-picked experiences loved by travellers"
                :href="route('activities.index')"
                link-label="View all activities" />

            <div class="relative">
                <ul class="rail" x-ref="rail">
                    @foreach ($activities as $activity)
                        <li class="w-[270px]">
                            <x-ui.card :item="$activity" class="h-full" />
                        </li>
                    @endforeach
                </ul>

                @foreach ([['prev', -1, 'm15 6-6 6 6 6', '-left-4'], ['next', 1, 'm9 6 6 6-6 6', '-right-4']] as [$key, $dir, $path, $side])
                    <button type="button" @click="scrollByCard({{ $dir }})"
                            aria-label="Scroll activities {{ $key === 'prev' ? 'back' : 'forward' }}"
                            class="absolute {{ $side }} top-[38%] hidden h-10 w-10 place-items-center rounded-full bg-white
                                   text-ink-700 shadow-lift transition hover:text-brand-700 lg:grid">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="{{ $path }}" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ==================== TOURS + TRAVEL GUIDE ==================== --}}
    <section class="bg-sand-50 py-14">
        <div class="container-page grid gap-12 lg:grid-cols-2">
            <div>
                <x-ui.section-heading
                    title="Top Tours &amp; Excursions"
                    subtitle="Unforgettable journeys from Marrakech"
                    :href="route('tours.index')"
                    link-label="View all tours" />

                <ul class="space-y-3">
                    @forelse ($tours as $tour)
                        <li class="flex gap-4 rounded-xl bg-white p-3 shadow-card transition hover:shadow-lift">
                            <div class="h-[74px] w-[86px] shrink-0 overflow-hidden rounded-lg bg-sand-200">
                                @if ($tour->featuredImageUrl('thumb'))
                                    <img src="{{ $tour->featuredImageUrl('thumb') }}" alt=""
                                         @if ($tour->featuredImageSrcset()) srcset="{{ $tour->featuredImageSrcset() }}" sizes="86px" @endif
                                         width="86" height="74" loading="lazy" decoding="async"
                                         class="h-full w-full object-cover">
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <h3 class="truncate text-sm font-semibold">
                                    <a href="{{ $tour->url() }}" class="hover:text-brand-700">{{ $tour->translatedTitle() }}</a>
                                </h3>

                                <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-ink-500">
                                    @if ($tour->durationLabel())
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 1.8" stroke-linecap="round"/>
                                            </svg>
                                            {{ $tour->durationLabel() }}
                                        </span>
                                    @endif

                                    @if ($tour->has_free_cancellation)
                                        <span class="inline-flex items-center gap-1 text-emerald-700">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="m5 12.5 4.5 4.5L19 7.5" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            Free Cancellation
                                        </span>
                                    @endif
                                </p>

                                {{-- Only rendered from real review data. --}}
                                @if ($tour->rating)
                                    <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-ink-800">
                                        <svg class="h-3.5 w-3.5 text-brand-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path d="m10 2 2.4 5 5.6.8-4 3.9 1 5.5-5-2.6-5 2.6 1-5.5-4-3.9 5.6-.8L10 2Z"/>
                                        </svg>
                                        {{ number_format((float) $tour->rating, 1) }}
                                        @if ($tour->review_count)
                                            <span class="font-normal text-ink-500">({{ $tour->review_count }} reviews)</span>
                                        @endif
                                    </p>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-col items-end justify-between gap-2">
                                @if ($tour->price_from)
                                    <p class="text-right text-[11px] text-ink-500">
                                        from <span class="block text-sm font-bold text-ink-900">€{{ (int) $tour->price_from }}</span>
                                    </p>
                                @endif
                                <a href="{{ $tour->url() }}" class="btn-outline">View Tour</a>
                            </div>
                        </li>
                    @empty
                        <li class="rounded-xl border border-dashed border-ink-200 p-6 text-sm text-ink-500">
                            Tours will appear here once published.
                        </li>
                    @endforelse
                </ul>
            </div>

            <div>
                <x-ui.section-heading
                    title="Marrakech Travel Guide"
                    subtitle="Everything you need to know"
                    :href="route('guide.index')"
                    link-label="Read the guide" />

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($guides as $guide)
                        <a href="{{ $guide->url() }}"
                           class="group relative flex h-44 items-end overflow-hidden rounded-xl bg-ink-800 p-4">
                            @if ($guide->featuredImageUrl('medium'))
                                <img src="{{ $guide->featuredImageUrl('medium') }}" alt=""
                                     @if ($guide->featuredImageSrcset()) srcset="{{ $guide->featuredImageSrcset() }}" sizes="(max-width: 640px) 90vw, 300px" @endif
                                     width="400" height="176" loading="lazy" decoding="async"
                                     class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            @endif
                            <span class="absolute inset-0 bg-gradient-to-t from-ink-950/90 via-ink-950/30 to-transparent"></span>

                            <span class="relative flex w-full items-end justify-between gap-3">
                                <span class="text-sm font-semibold leading-snug text-white">
                                    {{ $guide->translatedTitle() }}
                                </span>
                                <span class="tile-arrow shrink-0" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== MAP + BLOG ==================== --}}
    <section class="container-page grid gap-12 py-14 lg:grid-cols-2">
        <div>
            <div class="mb-6 flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold sm:text-3xl">Explore Marrakech Map</h2>
                    <p class="mt-1 text-sm text-ink-500">Find places, activities and must-see spots</p>
                </div>
                <a href="{{ route('map') }}" class="btn-outline shrink-0">
                    Open Interactive Map
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>

            {{-- The map library is imported only once this block nears the viewport, so an
                 interactive map never competes with LCP (§45). --}}
            <div x-data="lazyBlock" class="overflow-hidden rounded-xl border border-ink-100 bg-sand-100">
                <div x-show="ready" x-cloak
                     x-init="$watch('ready', value => value && window.initMarrakechMap($refs.map, @js($mapPoints)))"
                     class="h-[320px] w-full">
                    <div x-ref="map" class="h-full w-full"></div>
                </div>

                <div x-show="!ready" class="grid h-[320px] place-items-center text-sm text-ink-500">Loading map…</div>

                <div class="flex flex-wrap gap-2 border-t border-ink-100 bg-white px-3 py-3">
                    @foreach ([
                        ['Activities', 'activity'], ['Places', 'place'], ['Restaurants', 'restaurant'],
                        ['Hotels', 'accommodation'], ['Tours', 'tour'], ['Shopping', 'shopping'],
                    ] as [$chipLabel, $chipType])
                        <a href="{{ route('map', ['type' => $chipType]) }}" class="chip">{{ $chipLabel }}</a>
                    @endforeach
                </div>
            </div>

            <p class="mt-3 text-xs text-ink-500">Map data &copy; OpenStreetMap contributors.</p>
        </div>

        <div>
            <x-ui.section-heading
                title="Latest from the Blog"
                subtitle="Travel tips, guides &amp; inspiration"
                :href="route('blog.index')"
                link-label="View all posts" />

            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ($posts as $post)
                    <a href="{{ $post->url() }}" class="group relative flex h-64 items-end overflow-hidden rounded-xl bg-ink-800 p-4">
                        @if ($post->featuredImageUrl('medium'))
                            <img src="{{ $post->featuredImageUrl('medium') }}" alt=""
                                 @if ($post->featuredImageSrcset()) srcset="{{ $post->featuredImageSrcset() }}" sizes="(max-width: 640px) 90vw, 240px" @endif
                                 width="400" height="256" loading="lazy" decoding="async"
                                 class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                        @endif
                        <span class="absolute inset-0 bg-gradient-to-t from-ink-950/92 via-ink-950/35 to-transparent"></span>
                        <span class="relative">
                            @if ($post->category)
                                <span class="badge mb-2 bg-brand-700 text-white">
                                    {{ $post->category->getTranslation('name', app()->getLocale(), true) }}
                                </span>
                            @endif
                            <span class="block text-sm font-semibold leading-snug text-white">
                                {{ $post->translatedTitle() }}
                            </span>
                            <span class="mt-1 block text-[11px] text-white/70">
                                {{ $post->published_at?->format('M j, Y') }} &middot; {{ $post->reading_minutes }} min read
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ==================== CTA ==================== --}}
    <section class="container-page pb-16">
        <div class="relative isolate overflow-hidden rounded-2xl bg-ink-900 px-6 py-12">
            @if (file_exists(public_path('images/hero/cta.jpg')))
                <img src="{{ asset('images/hero/cta.jpg') }}" alt="" loading="lazy" decoding="async"
                     class="absolute inset-0 -z-10 h-full w-full object-cover">
                <span class="absolute inset-0 -z-10 bg-ink-950/75"></span>
            @endif

            <div class="flex flex-col items-center justify-between gap-5 text-center sm:flex-row sm:text-left">
                <div>
                    <h2 class="text-2xl font-bold text-white sm:text-[1.75rem]">Ready to live the Marrakech experience?</h2>
                    <p class="mt-2 text-sm text-ink-300">Plan your trip with guides written from the ground up.</p>
                </div>
                <a href="{{ route('guide.index') }}" class="btn-primary shrink-0">Plan Your Trip Now</a>
            </div>
        </div>
    </section>
</x-layouts.app>
