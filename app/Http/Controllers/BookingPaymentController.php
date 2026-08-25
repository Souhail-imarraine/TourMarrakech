<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Bookings\Models\Booking;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Paying for a booking (master prompt §17).
 *
 * A booking is created by staff from a confirmed enquiry, and the customer is sent a link
 * to this page. The reference is the only credential — it is random, unguessable and
 * scoped to one booking — which avoids making travellers create an account just to pay.
 */
class BookingPaymentController extends Controller
{
    use BuildsPageMetadata;

    public function show(string $reference): View
    {
        $booking = Booking::query()->where('reference', $reference)->firstOrFail();

        $trail = $this->trail(['Booking', null]);

        return view('pages.bookings.confirmation', [
            'booking' => $booking,
            'paymentsEnabled' => app(PaymentService::class)->isEnabled(),
            'seo' => $this->seo()->forPage('Booking '.$booking->reference, 'Your booking with Marrakech Discovery.'),
            // A personal booking page must never be indexed.
            'noindex' => true,
            'schema' => $this->pageSchema($trail),
            'breadcrumbs' => $trail,
        ]);
    }

    public function checkout(string $reference, PaymentService $payments): RedirectResponse
    {
        $booking = Booking::query()->where('reference', $reference)->firstOrFail();

        abort_unless($payments->isEnabled(), 503, 'Online payment is not configured.');

        if (in_array($booking->payment_status, ['paid', 'refunded'], true)) {
            return redirect()->route('bookings.confirmation', $booking->reference);
        }

        $url = $payments->createCheckoutSession($booking);

        if ($url === null) {
            return back()->withErrors(['payment' => 'We could not start the payment. Please contact us.']);
        }

        return redirect()->away($url);
    }

    /**
     * Stripe's webhook.
     *
     * The only trustworthy signal that money moved: the browser can be closed before the
     * return URL loads, and a return URL can be forged, so payment state is written here
     * and nowhere else. CSRF is exempt because Stripe cannot hold a session token —
     * the signature check is what authenticates the request instead.
     */
    public function webhook(Request $request, PaymentService $payments): JsonResponse
    {
        $result = $payments->handleWebhook(
            $request->getContent(),
            $request->header('Stripe-Signature')
        );

        if ($result === null) {
            // 400 tells Stripe to retry; a 200 here would silently drop real payments.
            return response()->json(['received' => false], 400);
        }

        return response()->json(['received' => true, 'status' => $result['status']]);
    }
}
