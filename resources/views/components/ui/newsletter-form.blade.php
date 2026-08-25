@props(['source' => 'footer'])

<form method="POST" action="{{ route('newsletter.subscribe') }}" class="mt-4">
    @csrf
    <input type="hidden" name="source" value="{{ $source }}">

    <label for="newsletter-email-{{ $source }}" class="sr-only">Email address</label>
    <div class="flex gap-2">
        <input id="newsletter-email-{{ $source }}" type="email" name="email" required autocomplete="email"
               placeholder="Enter your email"
               class="w-full rounded-lg border-0 bg-white/10 px-3 py-2.5 text-sm text-white placeholder:text-ink-300
                      focus:bg-white/15 focus:outline-2 focus:outline-brand-500">
        <button type="submit" class="btn-primary shrink-0 !px-4 !py-2.5 text-xs">Subscribe</button>
    </div>

    {{-- Guarded with isset(): the footer renders on error pages too, and a 404 raised by
         the router never passes through the web group that shares the error bag. --}}
    @if (isset($errors) && $errors->has('email'))
        <p class="mt-2 text-xs text-brand-300">{{ $errors->first('email') }}</p>
    @endif

    @if (session()->has('newsletter_status'))
        <p class="mt-2 text-xs text-brand-300">{{ session('newsletter_status') }}</p>
    @endif

    {{-- Double opt-in is stated up front rather than buried: consent has to be informed
         for it to count (§31). --}}
    <p class="mt-2 text-[11px] text-ink-400">
        We will email you once to confirm. No spam, unsubscribe anytime.
    </p>
</form>
