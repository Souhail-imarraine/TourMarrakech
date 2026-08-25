@php
    $brand = config('marrakech.brand');
    $company = App\Domain\Shared\Support\Company::all();
@endphp

<footer class="mt-20 bg-ink-900 text-ink-200">
    <div class="container-page py-14">
        <div class="grid gap-x-8 gap-y-12 md:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-1">
                <div class="flex items-center gap-2.5">
                    <svg class="h-8 w-8 text-brand-500" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <path d="M16 2 8 11v19h16V11L16 2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                        <path d="M13 30V21a3 3 0 0 1 6 0v9" stroke="currentColor" stroke-width="2"/>
                        <path d="M4 30h24" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    <span class="leading-none">
                        <span class="block font-display text-lg font-bold text-white">MARRAKECH</span>
                        <span class="block text-[10px] font-semibold tracking-[0.22em] text-ink-400">DISCOVERY</span>
                    </span>
                </div>
                <p class="mt-4 text-sm leading-6 text-ink-300">
                    {{ $brand['description'] }}
                </p>

                {{-- Contact details, but only the ones that have actually been filled in.
                     A visitor checking whether real people are behind this looks here first. --}}
                @if (App\Domain\Shared\Support\Company::isContactable() || App\Domain\Shared\Support\Company::addressLine())
                    <address class="mt-5 space-y-1.5 text-sm not-italic text-ink-300">
                        @if (! empty($company['email']))
                            <div>
                                <a href="mailto:{{ $company['email'] }}" class="hover:text-brand-400">{{ $company['email'] }}</a>
                            </div>
                        @endif
                        @if (! empty($company['phone']))
                            <div>
                                <a href="tel:{{ preg_replace('/\s+/', '', $company['phone']) }}" class="hover:text-brand-400">{{ $company['phone'] }}</a>
                            </div>
                        @endif
                        @if ($footerAddress = App\Domain\Shared\Support\Company::addressLine())
                            <div>{{ $footerAddress }}</div>
                        @endif
                    </address>
                @endif

                {{-- Only networks with a URL actually configured are rendered. A row of
                     dead icons linking to "#" is worse than no row at all. --}}
                @php
                    $socialIcons = [
                        'facebook' => 'M13.5 21v-8h2.7l.4-3.1h-3.1V7.9c0-.9.25-1.5 1.55-1.5H16.7V3.6A21 21 0 0 0 14.3 3.5c-2.4 0-4 1.45-4 4.1v2.3H7.6V13h2.7v8h3.2Z',
                        'instagram' => 'M12 7.4A4.6 4.6 0 1 0 12 16.6 4.6 4.6 0 0 0 12 7.4Zm0 7.6a3 3 0 1 1 0-6 3 3 0 0 1 0 6Zm5.9-7.8a1.07 1.07 0 1 1-2.14 0 1.07 1.07 0 0 1 2.14 0ZM21 8.9c-.05-1.4-.37-2.65-1.4-3.67-1.02-1.03-2.26-1.35-3.67-1.4C14.5 3.74 9.5 3.74 8.07 3.83c-1.4.05-2.64.37-3.67 1.4C3.37 6.24 3.06 7.5 3 8.9c-.08 1.44-.08 6.44 0 7.88.05 1.4.37 2.65 1.4 3.67 1.03 1.03 2.27 1.35 3.67 1.4 1.44.09 6.44.09 7.87 0 1.4-.05 2.65-.37 3.67-1.4 1.03-1.02 1.35-2.26 1.4-3.67.08-1.44.08-6.43 0-7.87ZM19.2 18.3a3.04 3.04 0 0 1-1.71 1.71c-1.18.47-4 .36-5.31.36s-4.13.1-5.31-.36a3.04 3.04 0 0 1-1.71-1.71c-.47-1.18-.36-4-.36-5.31s-.1-4.13.36-5.31a3.04 3.04 0 0 1 1.71-1.71c1.18-.47 4-.36 5.31-.36s4.13-.1 5.31.36a3.04 3.04 0 0 1 1.71 1.71c.47 1.18.36 4 .36 5.31s.11 4.13-.36 5.31Z',
                        'tiktok' => 'M20 8.9a5.7 5.7 0 0 1-3.6-1.25v6.2a5.35 5.35 0 1 1-4.6-5.3v2.7a2.65 2.65 0 1 0 1.9 2.55V2.5h2.7A3.6 3.6 0 0 0 20 6.1v2.8Z',
                        'youtube' => 'M21.6 7.2a2.5 2.5 0 0 0-1.76-1.77C18.25 5 12 5 12 5s-6.25 0-7.84.43A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.76 1.77C5.75 19 12 19 12 19s6.25 0 7.84-.43a2.5 2.5 0 0 0 1.76-1.77A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8ZM10 15.1V8.9l5.2 3.1-5.2 3.1Z',
                    ];
                @endphp

                {{-- Settings win over config, so an editor can add a profile without a deploy. --}}
                @php
                    $activeSocial = array_filter(array_merge(
                        $brand['social'] ?? [],
                        array_intersect_key($company, array_flip(array_keys($socialIcons))),
                    ));
                @endphp

                @if ($activeSocial !== [])
                    <ul class="mt-5 flex gap-2.5">
                        @foreach ($activeSocial as $network => $url)
                            @continue (! isset($socialIcons[$network]))
                            <li>
                                <a href="{{ $url }}" rel="noopener me" target="_blank"
                                   class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-ink-200 transition hover:bg-brand-500 hover:text-white"
                                   aria-label="{{ ucfirst($network) }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="{{ $socialIcons[$network] }}"/>
                                    </svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">Explore</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('activities.index') }}" class="hover:text-brand-400">Things to Do</a></li>
                    <li><a href="{{ route('tours.index') }}" class="hover:text-brand-400">Tours &amp; Excursions</a></li>
                    <li><a href="{{ route('places.index') }}" class="hover:text-brand-400">Places</a></li>
                    <li><a href="{{ route('restaurants.index') }}" class="hover:text-brand-400">Food &amp; Restaurants</a></li>
                    <li><a href="{{ route('events.index') }}" class="hover:text-brand-400">Events</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">Travel Guide</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('guide.index') }}" class="hover:text-brand-400">Travel Guide</a></li>
                    <li><a href="{{ route('itineraries.index') }}" class="hover:text-brand-400">Itineraries</a></li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-brand-400">Blog</a></li>
                    <li><a href="{{ route('riads.index') }}" class="hover:text-brand-400">Where to Stay</a></li>
                    <li><a href="{{ route('activities.audience', 'families') }}" class="hover:text-brand-400">With Kids</a></li>
                    <li><a href="{{ route('activities.audience', 'free') }}" class="hover:text-brand-400">Free Things to Do</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">Neighbourhoods</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach (cache()->remember('nav:locations', 3600, fn () => \App\Domain\Catalog\Models\Location::query()->active()->neighbourhoods()->orderBy('position')->limit(5)->get()) as $footerLocation)
                        <li>
                            <a href="{{ $footerLocation->url() }}" class="hover:text-brand-400">
                                {{ $footerLocation->getTranslation('name', app()->getLocale(), true) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">Newsletter</h2>
                <p class="mt-4 text-sm text-ink-300">Get travel tips and guides straight to your inbox.</p>
                <x-ui.newsletter-form />
            </div>
        </div>

        {{-- Three stacked rows rather than one crowded strip: links, then the accuracy
             note, then the legal line. Each is a different kind of information and reads
             badly when they sit shoulder to shoulder. --}}
        <div class="mt-14 border-t border-ink-800 pt-8">
            <nav aria-label="Company">
                <ul class="flex flex-wrap items-center gap-x-8 gap-y-3 text-sm">
                    <li><a href="{{ route('about') }}" class="text-ink-300 transition hover:text-brand-400">About us</a></li>
                    <li><a href="{{ route('contact') }}" class="text-ink-300 transition hover:text-brand-400">Contact</a></li>
                    <li><a href="{{ route('privacy') }}" class="text-ink-300 transition hover:text-brand-400">Privacy policy</a></li>
                    <li><a href="{{ route('terms') }}" class="text-ink-300 transition hover:text-brand-400">Terms of use</a></li>
                </ul>
            </nav>

            <p class="mt-8 max-w-2xl text-xs leading-6 text-ink-400">
                Prices and opening hours are checked periodically and shown with the date they were
                last verified. Always confirm before travelling.
            </p>

            <p class="mt-8 border-t border-ink-800/70 pt-6 text-xs leading-6 text-ink-500">
                &copy; {{ date('Y') }} {{ App\Domain\Shared\Support\Company::legalName() }}. All rights reserved.
                @if (! empty($company['registration']))
                    <span class="ml-2">{{ $company['registration'] }}</span>
                @endif
            </p>
        </div>
    </div>
</footer>
