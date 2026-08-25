<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Shared\Models\NewsletterSubscriber;
use App\Notifications\ConfirmNewsletterSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/**
 * Double opt-in newsletter signup (master prompt §31).
 *
 * Nothing is mailed until the address is confirmed, and consent is timestamped.
 */
class NewsletterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // Format only, deliberately not `dns`: DNS validation puts a network lookup in
            // the request path, so a slow resolver turns into a slow form and an
            // unreachable one rejects perfectly valid addresses. Double opt-in already
            // does the real verification — an address that cannot receive the
            // confirmation never becomes mailable.
            'email' => ['required', 'email:rfc', 'max:255'],
            'source' => ['nullable', 'string', 'max:60'],
        ]);

        $subscriber = NewsletterSubscriber::firstOrCreate(
            ['email' => mb_strtolower($validated['email'])],
            [
                'locale' => app()->getLocale(),
                'source' => $validated['source'] ?? 'footer',
                'status' => 'pending',
            ],
        );

        // Re-subscribing after unsubscribing restarts the opt-in rather than silently
        // reactivating an address someone deliberately removed.
        if ($subscriber->status === 'unsubscribed') {
            $subscriber->update([
                'status' => 'pending',
                'unsubscribed_at' => null,
                'consented_at' => now(),
            ]);
        }

        // Already-confirmed addresses are not re-mailed: a confirmation link sent to
        // somebody who is already subscribed is just a way to get marked as spam.
        if ($subscriber->status !== 'confirmed') {
            Notification::route('mail', $subscriber->email)
                ->notify(new ConfirmNewsletterSubscription($subscriber));
        }

        return back()->with('newsletter_status', $subscriber->status === 'confirmed'
            ? 'You are already subscribed.'
            : 'Almost there — check your inbox to confirm your subscription.');
    }

    public function confirm(string $token): RedirectResponse
    {
        $subscriber = NewsletterSubscriber::where('confirmation_token', $token)->firstOrFail();

        $subscriber->confirm();

        return redirect()->route('home')->with('newsletter_status', 'Thanks — your subscription is confirmed.');
    }
}
