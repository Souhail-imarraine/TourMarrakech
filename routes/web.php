<?php

declare(strict_types=1);

use App\Http\Controllers\BookingPaymentController;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

/*
 * URLs follow master prompt §24: short, readable, keyword-relevant and free of query
 * parameters on anything indexable.
 *
 * Locale handling (§19): every public route is registered once per enabled locale.
 * English stays unprefixed so the primary language has a single canonical URL; any
 * additional locale is served under /fr, /ar or /es. Serving English at both `/` and
 * `/en/` would split ranking signals across two URLs for identical content.
 *
 * The routes themselves live in routes/public.php and hardcode no language segment, so
 * enabling French is a config change rather than a routing change.
 */
foreach (Locales::enabled() as $locale) {
    $prefix = Locales::prefix($locale);

    Route::prefix($prefix)
        // Prefixed locales get their own route-name namespace ("fr.home"), while the
        // default locale keeps the bare names every template already uses.
        ->name($prefix === '' ? '' : $locale.'.')
        ->group(function () use ($locale): void {
            require __DIR__.'/public.php';
        });
}

/*
 * Stripe webhook (§17).
 *
 * Registered outside the locale loop because it is a machine endpoint with no language,
 * and exempted from CSRF in bootstrap/app.php because Stripe cannot carry a session
 * token — the payload signature authenticates it instead.
 */
Route::post('/webhooks/stripe', [BookingPaymentController::class, 'webhook'])
    ->middleware('bookings.enabled')
    ->name('webhooks.stripe');
