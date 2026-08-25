@php
    // Navigation is read from the database so editors control it, and cached because it
    // renders on every single page (master prompt §34).
    $navCategories = cache()->remember('nav:activity-categories', 3600, fn () =>
        \App\Domain\Catalog\Models\Category::query()
            ->active()->ofType('activity')->roots()->orderBy('position')->limit(8)->get()
    );

    $navLocations = cache()->remember('nav:locations', 3600, fn () =>
        \App\Domain\Catalog\Models\Location::query()
            ->active()->neighbourhoods()->orderBy('position')->limit(6)->get()
    );

    $locale = app()->getLocale();
@endphp

<header x-data="{ mobileOpen: false, openMenu: null }" class="sticky top-0 z-40 bg-white shadow-sm">
    <div class="container-page">
        {{-- Utility row --}}
        <div class="flex h-16 items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="{{ config('marrakech.brand.name') }} home">
                <svg class="h-8 w-8 text-brand-500" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <path d="M16 2 8 11v19h16V11L16 2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M13 30V21a3 3 0 0 1 6 0v9" stroke="currentColor" stroke-width="2"/>
                    <path d="M4 30h24" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span class="leading-none">
                    <span class="block font-display text-lg font-bold tracking-tight text-ink-900">MARRAKECH</span>
                    <span class="block text-[10px] font-semibold tracking-[0.22em] text-ink-500">DISCOVERY</span>
                </span>
            </a>

            <div class="flex items-center gap-2 sm:gap-4">
                {{-- Guest favourites live in localStorage until accounts arrive (§30). --}}
                <a href="{{ route('saved') }}" x-data="favouritesCount"
                   class="hidden flex-col items-center gap-0.5 text-[11px] font-medium text-ink-600 hover:text-brand-700 sm:flex">
                    <span class="relative">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 20s-7-4.4-7-9.3A4.2 4.2 0 0 1 12 8a4.2 4.2 0 0 1 7 2.7C19 15.6 12 20 12 20Z" stroke-linejoin="round"/>
                        </svg>
                        <span x-show="count > 0" x-text="count" x-cloak
                              class="absolute -right-2 -top-1.5 rounded-full bg-brand-500 px-1.5 text-[10px] font-bold text-white"></span>
                    </span>
                    Saved
                </a>

                <a href="{{ route('map') }}"
                   class="hidden flex-col items-center gap-0.5 border-l border-ink-100 pl-4 text-[11px] font-medium text-ink-600 hover:text-brand-700 sm:flex">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m9 4-6 2.5v13L9 17l6 3 6-2.5v-13L15 7 9 4Z" stroke-linejoin="round"/>
                        <path d="M9 4v13M15 7v13" stroke-linejoin="round"/>
                    </svg>
                    Map
                </a>

                {{-- Language switcher. Locales beyond the enabled one are shown as coming
                     rather than hidden, so the switcher does not appear broken mid-rollout. --}}
                <div x-data="{ open: false }" class="relative hidden sm:block">
                    <button type="button" @click="open = !open" :aria-expanded="open"
                            class="flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-xs font-medium text-ink-700 hover:bg-sand-100">
                        <x-ui.flag :locale="$locale" />
                        {{ strtoupper($locale) }}
                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" stroke-linecap="round"/>
                        </svg>
                    </button>

                    <div x-show="open" x-cloak @click.outside="open = false" x-transition.opacity
                         class="absolute right-0 top-full z-50 mt-1 w-44 rounded-xl border border-ink-100 bg-white p-1.5 shadow-lift">
                        @foreach (config('marrakech.locales.names') as $code => $label)
                            @php $enabled = in_array($code, config('marrakech.locales.enabled'), true); @endphp
                            <span @class([
                                'flex items-center gap-2 rounded-lg px-3 py-2 text-xs',
                                'font-semibold text-brand-700 bg-brand-50' => $code === $locale,
                                'text-ink-500' => ! $enabled,
                                'text-ink-700' => $enabled && $code !== $locale,
                            ])>
                                <x-ui.flag :locale="$code" />
                                {{ $label }}
                                @unless ($enabled)
                                    <span class="ml-auto text-[10px] uppercase tracking-wide">soon</span>
                                @endunless
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- Account. Visitors can use everything without one; it exists so a saved
                     list survives changing device. --}}
                @auth
                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                        @csrf
                        <button type="submit" class="rounded-lg px-2 py-1.5 text-xs font-medium text-ink-600 hover:text-brand-700">
                            Sign out
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="hidden rounded-lg px-2 py-1.5 text-xs font-medium text-ink-600 hover:text-brand-700 sm:block">
                        Sign in
                    </a>
                @endauth

                <a href="{{ route('guide.index') }}" class="btn-primary hidden !px-4 !py-2 text-xs sm:inline-flex">
                    Plan Your Trip
                </a>

                <button type="button" @click="mobileOpen = !mobileOpen"
                        class="rounded-lg p-2 text-ink-700 hover:bg-sand-100 lg:hidden"
                        :aria-expanded="mobileOpen" aria-controls="mobile-nav" aria-label="Toggle navigation">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path x-show="!mobileOpen" d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/>
                        <path x-show="mobileOpen" x-cloak d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Primary navigation --}}
        <nav class="hidden border-t border-ink-100 lg:block" aria-label="Primary">
            <ul class="flex items-center gap-7 py-3 text-sm font-medium text-ink-700">
                <li class="relative" @mouseenter="openMenu = 'discover'" @mouseleave="openMenu = null">
                    <button type="button" class="flex items-center gap-1 hover:text-brand-700"
                            @click="openMenu = openMenu === 'discover' ? null : 'discover'"
                            :aria-expanded="openMenu === 'discover'">
                        Discover Marrakech
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <div x-show="openMenu === 'discover'" x-cloak x-transition.opacity
                         class="absolute left-0 top-full z-50 w-64 rounded-xl border border-ink-100 bg-white p-3 shadow-lift">
                        <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wide text-ink-500">Neighbourhoods</p>
                        @foreach ($navLocations as $navLocation)
                            <a href="{{ $navLocation->url() }}" class="block rounded-lg px-3 py-2 hover:bg-sand-100 hover:text-brand-700">
                                {{ $navLocation->getTranslation('name', $locale, true) }}
                            </a>
                        @endforeach
                    </div>
                </li>

                <li><a href="{{ route('activities.index') }}" class="hover:text-brand-700">Things To Do</a></li>

                <li class="relative" @mouseenter="openMenu = 'tours'" @mouseleave="openMenu = null">
                    <button type="button" class="flex items-center gap-1 hover:text-brand-700"
                            @click="openMenu = openMenu === 'tours' ? null : 'tours'"
                            :aria-expanded="openMenu === 'tours'">
                        Tours &amp; Excursions
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <div x-show="openMenu === 'tours'" x-cloak x-transition.opacity
                         class="absolute left-0 top-full z-50 w-64 rounded-xl border border-ink-100 bg-white p-3 shadow-lift">
                        <a href="{{ route('tours.index') }}" class="block rounded-lg px-3 py-2 hover:bg-sand-100 hover:text-brand-700">All tours</a>
                        <a href="{{ route('tours.dayTrips') }}" class="block rounded-lg px-3 py-2 hover:bg-sand-100 hover:text-brand-700">Day trips</a>
                        @foreach ($navCategories->take(5) as $navCategory)
                            <a href="{{ route('activities.category', $navCategory->slug) }}"
                               class="block rounded-lg px-3 py-2 hover:bg-sand-100 hover:text-brand-700">
                                {{ $navCategory->getTranslation('name', $locale, true) }}
                            </a>
                        @endforeach
                    </div>
                </li>

                <li><a href="{{ route('places.index') }}" class="hover:text-brand-700">Places</a></li>
                <li><a href="{{ route('restaurants.index') }}" class="hover:text-brand-700">Food &amp; Restaurants</a></li>
                <li><a href="{{ route('riads.index') }}" class="hover:text-brand-700">Riads &amp; Hotels</a></li>
                <li><a href="{{ route('itineraries.index') }}" class="hover:text-brand-700">Itineraries</a></li>
                <li><a href="{{ route('blog.index') }}" class="hover:text-brand-700">Blog</a></li>
                <li><a href="{{ route('guide.index') }}" class="hover:text-brand-700">Travel Guide</a></li>
            </ul>
        </nav>
    </div>

    {{-- Mobile navigation --}}
    <div id="mobile-nav" x-show="mobileOpen" x-cloak x-transition
         class="border-t border-ink-100 bg-white lg:hidden">
        <nav class="container-page space-y-1 py-4 text-sm font-medium" aria-label="Mobile">
            <a href="{{ route('activities.index') }}" class="block rounded-lg px-3 py-2.5 hover:bg-sand-100">Things To Do</a>
            <a href="{{ route('tours.index') }}" class="block rounded-lg px-3 py-2.5 hover:bg-sand-100">Tours &amp; Excursions</a>
            <a href="{{ route('places.index') }}" class="block rounded-lg px-3 py-2.5 hover:bg-sand-100">Places</a>
            <a href="{{ route('restaurants.index') }}" class="block rounded-lg px-3 py-2.5 hover:bg-sand-100">Food &amp; Restaurants</a>
            <a href="{{ route('riads.index') }}" class="block rounded-lg px-3 py-2.5 hover:bg-sand-100">Riads &amp; Hotels</a>
            <a href="{{ route('itineraries.index') }}" class="block rounded-lg px-3 py-2.5 hover:bg-sand-100">Itineraries</a>
            <a href="{{ route('blog.index') }}" class="block rounded-lg px-3 py-2.5 hover:bg-sand-100">Blog</a>
            <a href="{{ route('guide.index') }}" class="block rounded-lg px-3 py-2.5 hover:bg-sand-100">Travel Guide</a>
            <a href="{{ route('search') }}" class="block rounded-lg px-3 py-2.5 hover:bg-sand-100">Search</a>
            <a href="{{ route('guide.index') }}" class="btn-primary mt-3 w-full">Plan Your Trip</a>
        </nav>
    </div>
</header>
