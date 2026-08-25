<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Seo\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies admin-managed redirects (master prompt §12, §39).
 *
 * Runs only after the router has produced a 404, so a live route always wins and this
 * costs nothing on the normal path — no redirect lookup happens for pages that exist.
 */
class HandleManagedRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 404) {
            return $response;
        }

        $path = '/'.ltrim($request->path(), '/');

        $redirect = Cache::remember(
            'redirect:'.md5($path),
            600,
            fn () => Redirect::query()->active()->where('from_path', $path)->first()
        );

        if ($redirect === null) {
            return $response;
        }

        // Fire-and-forget analytics; must never break the redirect itself.
        $redirect->forceFill([
            'hits' => $redirect->hits + 1,
            'last_hit_at' => now(),
        ])->saveQuietly();

        if ($redirect->isGone()) {
            return response()->view('errors.410', [], 410);
        }

        return redirect()->to($redirect->to_path, $redirect->status_code);
    }
}
