<x-layouts.app :seo="$seo" :schema="$schema" :noindex="$noindex">
    @php
        $paid = in_array($booking->payment_status, ['paid', 'deposit_paid'], true);
        $cancelled = in_array($booking->status, ['cancelled', 'refunded'], true);
    @endphp

    <div class="container-page py-12">
        <div class="mx-auto max-w-2xl">
            <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

            <div class="rounded-2xl border border-ink-100 bg-white p-7 shadow-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-ink-500">Booking reference</p>
                        <p class="font-display text-2xl font-bold">{{ $booking->reference }}</p>
                    </div>
                    <span @class([
                        'badge',
                        'bg-emerald-100 text-emerald-800' => $booking->status === 'confirmed',
                        'bg-brand-50 text-brand-700' => $booking->status === 'pending',
                        'bg-ink-100 text-ink-700' => $cancelled,
                    ])>{{ \Illuminate\Support\Str::headline($booking->status) }}</span>
                </div>

                <dl class="mt-6 grid gap-4 border-t border-ink-100 pt-6 sm:grid-cols-2">
                    <div><dt class="text-xs text-ink-500">Name</dt><dd class="font-medium">{{ $booking->customer_name }}</dd></div>
                    <div><dt class="text-xs text-ink-500">People</dt><dd class="font-medium">{{ $booking->people }}</dd></div>
                    <div>
                        <dt class="text-xs text-ink-500">Date</dt>
                        <dd class="font-medium">{{ $booking->travel_date?->format('j F Y') ?? 'To be confirmed' }}</dd>
                    </div>
                    @if ($booking->amount())
                        <div>
                            <dt class="text-xs text-ink-500">Total</dt>
                            <dd class="font-medium">{{ number_format($booking->amount(), 2) }} {{ $booking->currency }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($paid)
                    <p class="mt-6 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        Payment received. You will get a confirmation email shortly — keep this
                        reference for any questions.
                    </p>
                @elseif ($cancelled)
                    <p class="mt-6 rounded-lg bg-ink-50 px-4 py-3 text-sm text-ink-700">
                        This booking has been {{ $booking->status }}.
                    </p>
                @elseif ($paymentsEnabled && $booking->amount_minor)
                    <form method="POST" action="{{ route('bookings.checkout', $booking->reference) }}" class="mt-6">
                        @csrf
                        <button type="submit" class="btn-primary w-full">
                            Pay {{ number_format($booking->amount(), 2) }} {{ $booking->currency }} securely
                        </button>
                        {{-- Said plainly: people are right to be wary of typing card details
                             into a small site they found through search. --}}
                        <p class="mt-3 text-center text-xs text-ink-500">
                            Payment is handled by Stripe. Your card details never reach our servers.
                        </p>
                    </form>

                    @error('payment')
                        <p class="mt-2 text-center text-xs text-brand-700">{{ $message }}</p>
                    @enderror
                @else
                    <p class="mt-6 rounded-lg bg-sand-100 px-4 py-3 text-sm text-ink-700">
                        We will be in touch to arrange payment. Nothing is charged automatically.
                    </p>
                @endif

                @if (request()->boolean('cancelled'))
                    <p class="mt-4 text-center text-xs text-ink-500">
                        Payment was cancelled — nothing has been charged. You can try again above.
                    </p>
                @endif
            </div>

            <p class="mt-5 text-center text-sm text-ink-600">
                Questions? <a href="{{ route('home') }}" class="font-semibold text-brand-700 hover:underline">Get in touch</a>.
            </p>
        </div>
    </div>
</x-layouts.app>
