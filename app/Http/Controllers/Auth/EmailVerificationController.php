<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Email verification (master prompt §23).
 *
 * Available and encouraged, but not a gate on using the site: these accounts exist to
 * save a shortlist, and blocking that behind an inbox round-trip would cost more users
 * than the risk justifies. Verification matters for staff accounts, which is where the
 * `verified` middleware belongs when 2FA and partner payouts arrive.
 */
class EmailVerificationController extends Controller
{
    use BuildsPageMetadata;

    public function notice(): View
    {
        return view('pages.auth.verify-email', [
            'seo' => $this->seo()->forPage('Verify your email', 'Confirm your email address.'),
            'noindex' => true,
            'schema' => $this->pageSchema($this->trail(['Verify email', null])),
            'breadcrumbs' => $this->trail(['Verify email', null]),
        ]);
    }

    /**
     * The signed link from the email.
     *
     * EmailVerificationRequest validates the signature and that the hash matches this
     * user, so a link cannot be replayed for a different account.
     */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('saved')->with('auth_status', 'Your email is already verified.');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->route('saved')->with('auth_status', 'Thank you — your email is verified.');
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('saved');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('auth_status', 'A fresh verification link is on its way.');
    }
}
