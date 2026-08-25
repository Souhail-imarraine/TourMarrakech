<x-layouts.app :seo="$seo" :schema="$schema" :noindex="$noindex">
    <x-ui.auth-card title="Sign in" subtitle="Pick up your saved list on any device.">
        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4" x-data="guestFavouritesField">
            @csrf
            <input type="hidden" name="guest_favourites" x-ref="guestFavourites">

            <div>
                <label for="email" class="block text-xs font-medium text-ink-600">Email</label>
                <input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2.5 text-sm focus:border-brand-400 focus:outline-none">
                @error('email') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-ink-600">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2.5 text-sm focus:border-brand-400 focus:outline-none">
            </div>

            <label class="flex items-center gap-2 text-sm text-ink-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-ink-300 text-brand-700 focus:ring-brand-400">
                Keep me signed in
            </label>

            <button type="submit" class="btn-primary w-full">Sign in</button>
        </form>

        <x-slot:footer>
            <p class="mt-5 text-center text-sm text-ink-600">
                No account yet?
                <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Create one</a>
            </p>
        </x-slot:footer>
    </x-ui.auth-card>
</x-layouts.app>
