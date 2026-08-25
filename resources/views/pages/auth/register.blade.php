<x-layouts.app :seo="$seo" :schema="$schema" :noindex="$noindex">
    <x-ui.auth-card
        title="Create an account"
        subtitle="Save places across devices and pick your trip up where you left it. Free, and we never sell your address.">

        {{-- Carries the browser's guest list so signing up merges rather than discards it. --}}
        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4" x-data="guestFavouritesField">
            @csrf
            <input type="hidden" name="guest_favourites" x-ref="guestFavourites">

            <div>
                <label for="name" class="block text-xs font-medium text-ink-600">Your name</label>
                <input id="name" name="name" required autocomplete="name" maxlength="120" value="{{ old('name') }}"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2.5 text-sm focus:border-brand-400 focus:outline-none">
                @error('name') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-medium text-ink-600">Email</label>
                <input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2.5 text-sm focus:border-brand-400 focus:outline-none">
                @error('email') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-ink-600">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2.5 text-sm focus:border-brand-400 focus:outline-none">
                <p class="mt-1 text-[11px] text-ink-500">
                    At least 8 characters with letters and numbers. Passwords found in known
                    breaches are rejected.
                </p>
                @error('password') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-medium text-ink-600">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2.5 text-sm focus:border-brand-400 focus:outline-none">
            </div>

            <button type="submit" class="btn-primary w-full">Create account</button>
        </form>

        <x-slot:footer>
            <p class="mt-5 text-center text-sm text-ink-600">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Sign in</a>
            </p>
        </x-slot:footer>
    </x-ui.auth-card>
</x-layouts.app>
