<x-layouts.app :seo="$seo" :schema="$schema">
    @php($company = App\Domain\Shared\Support\Company::all())

    <div class="container-page py-10 sm:py-14">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="max-w-2xl">
            <h1 class="text-3xl font-bold sm:text-4xl">About {{ config('marrakech.brand.name') }}</h1>
            <p class="mt-4 text-lg leading-8 text-ink-600">
                A practical guide to Marrakech — what to do, where to stay and where to eat — written to
                answer the questions travellers actually ask before a trip.
            </p>
        </header>

        <div class="mt-14 grid gap-12 lg:grid-cols-3 lg:gap-16">
            <div class="space-y-12 lg:col-span-2">
                <section>
                    <h2 class="text-xl font-semibold">How we research</h2>
                    <div class="mt-4 space-y-4 text-base leading-7 text-ink-600 max-w-2xl">
                        <p>
                            Every listing on this site is written by a person, checked against the venue's
                            own information, and dated so you can see how fresh it is. Where opening hours
                            or prices are given, they were correct on the date shown on the page.
                        </p>
                        <p>
                            Marrakech changes quickly — restaurants move, riads change hands, and ticket
                            prices rise. If something here is out of date, telling us is genuinely useful:
                            corrections go to the top of the queue.
                        </p>
                    </div>
                </section>

                <section>
                    <h2 class="text-xl font-semibold">How this site makes money</h2>
                    <div class="mt-4 space-y-4 text-base leading-7 text-ink-600 max-w-2xl">
                        <p>
                            Being straight about this matters more than it costs. When you send an enquiry
                            about a tour or a riad, we pass it to the operator, and on some bookings we may
                            earn a commission.
                        </p>
                        <p>
                            That never changes what appears in a guide or the order things are listed in.
                            Nobody can pay to be recommended here, and a listing is not an endorsement of
                            anything beyond what the page says about it.
                        </p>
                    </div>
                </section>

                @if ($authors->isNotEmpty())
                    <section>
                        <h2 class="text-xl font-semibold">Who writes it</h2>

                        <ul class="mt-6 space-y-8">
                            @foreach ($authors as $author)
                                <li class="flex gap-5">
                                    @if ($author->avatar)
                                        <img src="{{ $author->avatar }}" alt=""
                                             width="64" height="64" loading="lazy"
                                             class="h-16 w-16 flex-none rounded-full object-cover">
                                    @endif

                                    <div>
                                        <h3 class="font-semibold">{{ $author->name }}</h3>

                                        @if ($author->role)
                                            <p class="text-sm text-ink-500">{{ $author->role }}</p>
                                        @endif

                                        @if ($author->bio)
                                            <p class="mt-2 text-base leading-7 text-ink-600">{{ $author->bio }}</p>
                                        @endif

                                        @if ($author->credentials)
                                            <p class="mt-2 text-sm text-ink-500">{{ $author->credentials }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <aside class="lg:col-span-1 lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-2xl border border-ink-200 bg-sand-50 p-6">
                    <h2 class="text-lg font-semibold">Reach us</h2>

                    {{-- Rendered only when there is something real to show. A contact box with
                         placeholder details damages trust more than its absence. --}}
                    @unless (App\Domain\Shared\Support\Company::isContactable() || App\Domain\Shared\Support\Company::addressLine())
                        <p class="mt-3 text-sm leading-6 text-ink-600">
                            The contact form is the quickest way to reach us.
                        </p>
                    @endunless

                    <dl class="mt-4 space-y-3 text-sm">
                        @if (! empty($company['email']))
                            <div>
                                <dt class="text-ink-500">Email</dt>
                                <dd><a class="font-medium underline" href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a></dd>
                            </div>
                        @endif

                        @if (! empty($company['phone']))
                            <div>
                                <dt class="text-ink-500">Phone</dt>
                                <dd><a class="font-medium underline" href="tel:{{ preg_replace('/\s+/', '', $company['phone']) }}">{{ $company['phone'] }}</a></dd>
                            </div>
                        @endif

                        @if ($line = App\Domain\Shared\Support\Company::addressLine())
                            <div>
                                <dt class="text-ink-500">Address</dt>
                                <dd class="font-medium">{{ $line }}</dd>
                            </div>
                        @endif

                        @if (! empty($company['registration']))
                            <div>
                                <dt class="text-ink-500">Registration</dt>
                                <dd class="font-medium">{{ $company['registration'] }}</dd>
                            </div>
                        @endif
                    </dl>

                    <a href="{{ route('contact') }}"
                       class="btn-primary mt-6 w-full">
                        Send us a message
                    </a>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.app>
