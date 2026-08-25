<?php

declare(strict_types=1);

namespace App\Domain\Shared\Observers;

use App\Domain\Itineraries\Models\ItineraryItem;

/**
 * Keeps an itinerary's cached time and cost totals in step with its items.
 *
 * The totals are denormalised so listing pages can show "3 days · ~6h/day · from €95"
 * without aggregating every item, and this is what stops that cache going stale.
 */
class ItineraryItemObserver
{
    public function saved(ItineraryItem $item): void
    {
        $item->itinerary?->recalculateTotals();
    }

    public function deleted(ItineraryItem $item): void
    {
        $item->itinerary?->recalculateTotals();
    }
}
