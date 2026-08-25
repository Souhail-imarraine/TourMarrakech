<?php

use App\Http\Middleware\EnsureBookingsEnabled;
use App\Http\Middleware\HandleManagedRedirects;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Registered globally rather than on the `web` group: route middleware groups
        // only run for URLs that matched a route, and the whole point of this middleware
        // is to catch the ones that did not. It inspects the response after $next(), so
        // a live route always takes precedence.
        // Resolves the request locale from the URL prefix before any controller runs.
        $middleware->web(prepend: [SetLocale::class]);

        $middleware->append(HandleManagedRedirects::class);

        // Global rather than web-only: an asset or webhook response deserves these too.
        $middleware->append(SecurityHeaders::class);

        // Stripe cannot hold a session token; the webhook is authenticated by its
        // payload signature instead, verified in PaymentService::handleWebhook().
        $middleware->validateCsrfTokens(except: ['webhooks/stripe']);

        $middleware->alias(['bookings.enabled' => EnsureBookingsEnabled::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
