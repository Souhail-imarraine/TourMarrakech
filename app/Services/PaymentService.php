<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Bookings\Models\Booking;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;

/**
 * Card payments for bookings (master prompt §17, §40).
 *
 * Stripe Checkout rather than a card form on this site: the card details never touch our
 * servers, which removes almost all of the PCI surface. Stripe hosts the page, we hand it
 * an amount and a reference and it hands back a result.
 *
 * Disabled until keys are configured — exactly like WhatsApp — so an unconfigured
 * deployment shows no payment buttons rather than broken ones.
 */
class PaymentService
{
    public function isEnabled(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    private function client(): StripeClient
    {
        return new StripeClient(config('services.stripe.secret'));
    }

    /**
     * Creates a Checkout session for a booking and returns the URL to send the customer to.
     *
     * The booking reference travels in metadata and client_reference_id so the webhook can
     * find its way back to the right record without trusting anything in the return URL.
     */
    public function createCheckoutSession(Booking $booking): ?string
    {
        if (! $this->isEnabled() || $booking->amount_minor === null || $booking->amount_minor <= 0) {
            return null;
        }

        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'client_reference_id' => $booking->reference,
            'customer_email' => $booking->customer_email,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($booking->currency),
                    'unit_amount' => $booking->amount_minor,
                    'product_data' => [
                        'name' => 'Booking '.$booking->reference,
                        'description' => trim(($booking->people ?? 1).' × '
                            .($booking->travel_date?->format('j M Y') ?? 'date to confirm')),
                    ],
                ],
            ]],
            'metadata' => [
                'booking_id' => (string) $booking->getKey(),
                'booking_reference' => $booking->reference,
            ],
            'success_url' => route('bookings.confirmation', $booking->reference).'?paid=1',
            'cancel_url' => route('bookings.confirmation', $booking->reference).'?cancelled=1',
            // Cards go stale; an abandoned checkout should not hold a slot indefinitely.
            'expires_at' => now()->addHours(2)->timestamp,
        ]);

        $booking->forceFill([
            'payment_provider' => 'stripe',
            'payment_reference' => $session->id,
        ])->saveQuietly();

        return $session->url;
    }

    /**
     * Verifies and interprets a webhook payload.
     *
     * Signature verification is the whole security model here: without it anyone who
     * learns the endpoint could mark bookings paid by POSTing JSON at it.
     *
     * @return array{booking: Booking, status: string}|null
     */
    public function handleWebhook(string $payload, ?string $signature): ?array
    {
        $secret = config('services.stripe.webhook_secret');

        if (blank($secret) || $signature === null) {
            return null;
        }

        try {
            $event = Webhook::constructEvent($payload, $signature, $secret);
        } catch (SignatureVerificationException|\UnexpectedValueException) {
            return null;
        }

        if (! in_array($event->type, ['checkout.session.completed', 'checkout.session.expired'], true)) {
            return null;
        }

        /** @var CheckoutSession $session */
        $session = $event->data->object;

        $booking = Booking::query()
            ->where('reference', $session->client_reference_id)
            ->first();

        if ($booking === null) {
            return null;
        }

        if ($event->type === 'checkout.session.expired') {
            return ['booking' => $booking, 'status' => 'expired'];
        }

        // Trust the amount Stripe reports, not anything the client sent.
        $booking->forceFill([
            'payment_status' => $session->amount_total >= $booking->amount_minor ? 'paid' : 'deposit_paid',
            'paid_at' => now(),
            'status' => 'confirmed',
            'confirmed_at' => $booking->confirmed_at ?? now(),
        ])->save();

        return ['booking' => $booking, 'status' => 'paid'];
    }
}
