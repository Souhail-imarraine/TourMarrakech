<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Shared\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes the booking and payment flow while bookings are switched off.
 *
 * A 404 rather than a 403: with bookings disabled these URLs are not a thing the site
 * offers, so there is nothing to explain and nothing to advertise to a crawler.
 */
class EnsureBookingsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Setting::bookingsEnabled(), 404);

        return $next($request);
    }
}
