<x-layouts.app :seo="$seo" :schema="$schema" :noindex="$noindex">
    <x-ui.auth-card
        title="Verify your email"
        subtitle="We sent you a link. Confirming it secures your account — but you can carry on browsing and saving in the meantime.">

        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="btn-secondary w-full">Send the link again</button>
        </form>

        <x-slot:footer>
            <p class="mt-5 text-center text-sm text-ink-600">
                <a href="{{ route('saved') }}" class="font-semibold text-brand-700 hover:underline">Skip for now</a>
            </p>
        </x-slot:footer>
    </x-ui.auth-card>
</x-layouts.app>
