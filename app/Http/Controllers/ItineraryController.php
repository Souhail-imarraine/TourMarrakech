<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Itineraries\Models\Itinerary;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\RelatedContentService;
use Illuminate\Contracts\View\View;

/**
 * Curated day-by-day itineraries (master prompt §7).
 *
 * These are among the highest-intent pages on a travel site — "3 days in Marrakech" is a
 * search people make with a trip already booked — so each is a real editorial page with
 * its own content rather than a generated permutation.
 */
class ItineraryController extends Controller
{
    use BuildsPageMetadata;

    public function index(): View
    {
        $itineraries = Itinerary::query()
            ->published()
            ->with('categories.parent')
            ->orderBy('days')
            ->get();

        $trail = $this->trail(['Itineraries', null]);

        return view('pages.itineraries.index', [
            'itineraries' => $itineraries,
            'seo' => $this->seo()->forPage(
                'Marrakech Itineraries: 1, 2, 3 and 5-Day Plans',
                'Day-by-day Marrakech itineraries with realistic timings, walking routes and '
                    .'estimated costs — for first-timers, families, couples and tight budgets.',
                route('itineraries.index'),
            ),
            'schema' => $this->listingSchema($trail, $itineraries, 'Marrakech itineraries'),
            'breadcrumbs' => $trail,
        ]);
    }

    public function show(Itinerary $itinerary, RelatedContentService $related): View
    {
        abort_unless($itinerary->isPublished(), 404);

        $itinerary->load(['categories.parent', 'faqs', 'seo', 'items.itemable']);

        $trail = $this->trail(
            ['Itineraries', route('itineraries.index')],
            [$itinerary->translatedTitle(), null],
        );

        // Pins for the route map, in the order the day is actually walked.
        $mapPoints = $itinerary->items
            ->map(function ($item): ?array {
                $linked = $item->itemable;

                if ($linked === null || $linked->latitude === null) {
                    return null;
                }

                return [
                    'day' => $item->day,
                    'title' => $item->label(),
                    'url' => $item->url(),
                    'lat' => (float) $linked->latitude,
                    'lng' => (float) $linked->longitude,
                    'colour' => '#ef7c33',
                ];
            })
            ->filter()
            ->values()
            ->all();

        return view('pages.itineraries.show', [
            'itinerary' => $itinerary,
            'days' => $itinerary->itemsByDay(),
            'mapPoints' => $mapPoints,
            'related' => $related->for($itinerary),
            'seo' => $this->metaFor($itinerary),
            'schema' => $this->pageSchema($trail, $itinerary),
            'breadcrumbs' => $trail,
        ]);
    }
}
