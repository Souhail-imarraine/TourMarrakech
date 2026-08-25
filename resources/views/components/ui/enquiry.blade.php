@props(['item'])

@php
    $whatsapp = app(\App\Services\WhatsAppLinkBuilder::class);
    $type = $item->contentType();
@endphp

<section id="enquire" class="mt-12 rounded-2xl border border-ink-100 bg-sand-50 p-6" aria-labelledby="enquire-heading">
    <h2 id="enquire-heading" class="text-2xl font-bold">Ask about this</h2>
    <p class="mt-2 text-sm leading-7 text-ink-600">
        Send a question and we will reply within 24 hours. Nothing is booked or charged at
        this stage — we confirm availability and price with you first.
    </p>

    @if (session('lead_status'))
        <p class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('lead_status') }}
        </p>
    @endif

    {{-- WhatsApp is how most enquiries actually arrive in Morocco, so it sits above the
         form rather than below it. Hidden entirely when no business number is configured
         (§18) — a dead button is worse than none. --}}
    @if ($whatsapp->isEnabled())
        <a href="{{ $whatsapp->for($item) }}" rel="noopener" target="_blank"
           class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#25D366] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#1da851]">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M17.5 14.4c-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15s-.77.96-.94 1.16c-.17.2-.35.22-.65.07a8.2 8.2 0 0 1-2.4-1.48 9 9 0 0 1-1.66-2.07c-.17-.3 0-.46.13-.61.14-.14.3-.35.45-.53.15-.18.2-.3.3-.5.1-.2.05-.38-.02-.53-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.53.07-.8.38-.28.3-1.05 1.02-1.05 2.5s1.07 2.9 1.22 3.1c.15.2 2.1 3.2 5.09 4.49.71.3 1.27.49 1.7.63.71.22 1.36.19 1.88.12.57-.09 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.07-.13-.27-.2-.57-.35Z"/>
                <path d="M12 2a10 10 0 0 0-8.5 15.3L2 22l4.8-1.45A10 10 0 1 0 12 2Zm0 18.1a8.1 8.1 0 0 1-4.13-1.13l-.3-.18-3.05.92.93-2.97-.2-.31A8.1 8.1 0 1 1 12 20.1Z"/>
            </svg>
            Ask on WhatsApp
        </a>
    @endif

    <form method="POST" action="{{ route('leads.store', ['type' => $type, 'slug' => $item->slug]) }}"
          class="mt-6 grid gap-3 sm:grid-cols-2">
        @csrf

        {{-- Honeypot: hidden from people, irresistible to bots. --}}
        <input type="text" name="company" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

        <div>
            <label for="lead_name" class="block text-xs font-medium text-ink-600">Your name</label>
            <input id="lead_name" name="name" required maxlength="120" value="{{ old('name') }}"
                   class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
            @error('name') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="lead_email" class="block text-xs font-medium text-ink-600">Email</label>
            <input id="lead_email" name="email" type="email" maxlength="255" value="{{ old('email') }}"
                   class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
            @error('email') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="lead_phone" class="block text-xs font-medium text-ink-600">Phone or WhatsApp</label>
            <input id="lead_phone" name="phone" maxlength="40" value="{{ old('phone') }}"
                   class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
            @error('phone') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="lead_date" class="block text-xs font-medium text-ink-600">Date</label>
                <input id="lead_date" name="preferred_date" type="date" min="{{ now()->toDateString() }}"
                       value="{{ old('preferred_date') }}"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
                @error('preferred_date') <p class="mt-1 text-xs text-brand-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="lead_people" class="block text-xs font-medium text-ink-600">People</label>
                <input id="lead_people" name="people" type="number" min="1" max="60" value="{{ old('people', 2) }}"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
            </div>
        </div>

        <div class="sm:col-span-2">
            <label for="lead_message" class="block text-xs font-medium text-ink-600">Your question</label>
            <textarea id="lead_message" name="message" rows="3" maxlength="2000"
                      class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">{{ old('message') }}</textarea>
        </div>

        <div class="flex items-center justify-between gap-4 sm:col-span-2">
            <p class="text-xs text-ink-500">We reply within 24 hours. No payment is taken here.</p>
            <button type="submit" class="btn-primary !py-2.5 text-xs">Send enquiry</button>
        </div>
    </form>
</section>
