<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the request locale from the URL prefix (master prompt §19).
 *
 * English is served unprefixed and everything else under /fr, /ar, /es. Serving the
 * primary language at both `/` and `/en/` would split ranking signals between two URLs
 * for identical content, which is why `prefix_default` stays false.
 *
 * The locale is taken only from the URL — never from Accept-Language — because a page
 * whose content varies by header is uncacheable and uncrawlable: Googlebot would see one
 * language and a visitor another at the same address.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $enabled = (array) config('marrakech.locales.enabled');
        $default = (string) config('marrakech.locales.default');

        $segment = $request->segment(1);
        $locale = in_array($segment, $enabled, true) ? $segment : $default;

        app()->setLocale($locale);

        // Keeps generated URLs inside the current language without every route() call
        // having to pass the locale explicitly.
        if ($locale !== $default || config('marrakech.locales.prefix_default')) {
            url()->defaults(['locale' => $locale]);
        }

        return $next($request);
    }
}
