<x-layouts.app :seo="$seo" :schema="$schema">
    @php($company = App\Domain\Shared\Support\Company::all())

    <div class="container-page py-10 sm:py-14">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="max-w-2xl">
            <h1 class="text-3xl font-bold sm:text-4xl">Contact us</h1>
            <p class="mt-4 text-lg leading-8 text-ink-600">
                Questions about a trip to Marrakech, a correction to one of our guides, or a partnership —
                this reaches the team directly.
            </p>
        </header>

        <div class="mt-14 grid gap-12 lg:grid-cols-3 lg:gap-16">
            <div class="lg:col-span-2">
                @if (session('contact_status'))
                    <div role="status"
                         class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                        {{ session('contact_status') }}
                    </div>
                @endif

                <form id="contact-form" method="POST" action="{{ route('contact.store') }}"
                      class="grid gap-5 sm:grid-cols-2">
                    @csrf

                    {{-- Honeypot: hidden from people, irresistible to bots. --}}
                    <input type="text" name="company" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                    <div>
                        <label for="contact_name" class="block text-xs font-medium text-ink-600">Your name</label>
                        <input id="contact_name" name="name" required maxlength="120" value="{{ old('name') }}"
                               autocomplete="name"
                               class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
                        @error('name') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="contact_email" class="block text-xs font-medium text-ink-600">Email</label>
                        <input id="contact_email" name="email" type="email" required maxlength="255"
                               value="{{ old('email') }}" autocomplete="email"
                               class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
                        @error('email') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="contact_subject" class="block text-xs font-medium text-ink-600">What is this about?</label>
                        <select id="contact_subject" name="subject" required
                                class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
                            <option value="general" @selected(old('subject') === 'general')>A question about visiting Marrakech</option>
                            <option value="correction" @selected(old('subject') === 'correction')>A correction to one of your guides</option>
                            <option value="partnership" @selected(old('subject') === 'partnership')>Working together</option>
                            <option value="press" @selected(old('subject') === 'press')>Press</option>
                        </select>
                        @error('subject') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="contact_message" class="block text-xs font-medium text-ink-600">Message</label>
                        <textarea id="contact_message" name="message" required rows="6" minlength="10" maxlength="4000"
                                  class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">{{ old('message') }}</textarea>
                        @error('message') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <button type="submit"
                                class="btn-primary">
                            Send message
                        </button>

                        <p class="mt-3 text-xs leading-5 text-ink-500">
                            We use what you send only to reply to you — see our
                            <a href="{{ route('privacy') }}" class="underline">privacy policy</a>.
                            We reply within two working days.
                        </p>
                    </div>
                </form>
            </div>

            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-2xl border border-ink-200 bg-sand-50 p-6">
                    <h2 class="text-lg font-semibold">Other ways to reach us</h2>

                    @if (App\Domain\Shared\Support\Company::isContactable())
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
                        </dl>
                    @else
                        <p class="mt-3 text-sm leading-6 text-ink-600">
                            The form is the quickest way to reach us.
                        </p>
                    @endif
                </div>
            </aside>
        </div>
    </div>
</x-layouts.app>
