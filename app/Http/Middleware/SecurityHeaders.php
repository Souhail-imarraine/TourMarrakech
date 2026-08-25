<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Response headers that close off whole classes of attack.
 *
 * Deliberately not a Content-Security-Policy: this codebase uses inline Alpine handlers and
 * inline JSON-LD throughout, so any CSP strict enough to be worth having would break the
 * site, and one loose enough to pass (`unsafe-inline`) buys nothing but a passing grade on
 * a scanner. Adding a real CSP means adding nonces to every inline block first.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Stops the browser second-guessing a Content-Type, which is how a user-uploaded
        // image ends up executed as a script.
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // No reason for a travel guide to be framed; blocks clickjacking.
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Send the full URL within our own site, only the origin to third parties, and
        // nothing at all when downgrading to http.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Nothing here uses these, so decline them rather than leaving them available.
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(self), payment=(), usb=(), interest-cohort=()'
        );

        // HSTS is only meaningful over a real TLS connection, and setting it in local
        // development would pin a browser to https://127.0.0.1 for a year.
        if ($request->secure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $response;
    }
}
