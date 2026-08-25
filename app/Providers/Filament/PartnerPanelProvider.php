<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Partner\Widgets\PartnerOverview;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The partner portal of master prompt §16.
 *
 * A separate panel rather than extra permissions inside the admin: partners are outside
 * the organisation, and the safest way to guarantee they never see another business's
 * data is to give them a surface that contains nothing else. Every resource here scopes
 * to the signed-in user's partner in its own query, so a guessed record id returns
 * nothing rather than someone else's leads.
 */
class PartnerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('partner')
            ->path('partner')
            ->login()
            ->brandName('Marrakech Discovery — Partners')
            ->colors([
                // Deliberately a different accent from the staff admin, so it is obvious
                // at a glance which panel you are looking at.
                'primary' => Color::hex('#2f9e8f'),
                'gray' => Color::Slate,
            ])
            ->discoverResources(in: app_path('Filament/Partner/Resources'), for: 'App\Filament\Partner\Resources')
            ->discoverPages(in: app_path('Filament/Partner/Pages'), for: 'App\Filament\Partner\Pages')
            ->pages([Dashboard::class])
            ->widgets([PartnerOverview::class])
            ->discoverWidgets(in: app_path('Filament/Partner/Widgets'), for: 'App\Filament\Partner\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
