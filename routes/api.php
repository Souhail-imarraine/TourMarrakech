<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\ContentController;
use Illuminate\Support\Facades\Route;

/*
 * Versioned public API (master prompt §35).
 *
 * Versioned from the first release so a future mobile app or React front end can be
 * pinned to a contract. Rate limited because these endpoints are unauthenticated;
 * writes are deliberately absent until the partner auth model exists.
 */
Route::prefix('v1')
    ->middleware('throttle:60,1')
    ->group(function (): void {
        Route::get('search', [ContentController::class, 'search'])->name('api.v1.search');

        Route::get('{type}', [ContentController::class, 'index'])->name('api.v1.index');
        Route::get('{type}/{slug}', [ContentController::class, 'show'])->name('api.v1.show');
    });
