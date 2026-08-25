<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Domain\Catalog\Models\Location;

/**
 * Location select options, resolved once per request.
 *
 * Every content form has a location picker; without this each one would run its own
 * query on every render.
 */
final class LocationOptions
{
    /** @return array<int, string> */
    public static function all(): array
    {
        return once(fn (): array => Location::query()
            ->active()
            ->orderBy('type')
            ->orderBy('position')
            ->get()
            ->mapWithKeys(fn (Location $location): array => [
                $location->id => $location->getTranslation('name', 'en', true),
            ])
            ->all());
    }
}
