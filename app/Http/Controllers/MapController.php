<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Activities\Models\Activity;
use App\Domain\Catalog\Models\Location;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Events\Models\Event;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Domain\Shared\Models\ContentModel;
use App\Domain\Tours\Models\Tour;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * The interactive map (master prompt §8).
 *
 * Points are served from a cached JSON endpoint rather than inlined into the page, so the
 * HTML stays small and the map data can be fetched after first paint — the map is never
 * part of LCP.
 *
 * Filter state lives in the URL (/map?type=place&location=medina) so a filtered view is
 * shareable and linkable, which a purely client-side filter would not be.
 */
class MapController extends Controller
{
    use BuildsPageMetadata;

    /** Only types that are actually placed in the world. */
    private const TYPES = [
        'activity' => Activity::class,
        'place' => Place::class,
        'restaurant' => Restaurant::class,
        'accommodation' => Accommodation::class,
        'tour' => Tour::class,
        'event' => Event::class,
    ];

    /** Pin colours, matched to the category accents used across the site. */
    private const COLOURS = [
        'activity' => '#e2622c',
        'place' => '#8b5cf6',
        'restaurant' => '#e0a52b',
        'accommodation' => '#4b7bd4',
        'tour' => '#2f9e8f',
        'event' => '#d1568a',
    ];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        $activeType = isset(self::TYPES[$validated['type'] ?? '']) ? $validated['type'] : null;

        $trail = $this->trail(['Map', null]);

        return view('pages.map', [
            'activeType' => $activeType,
            'activeLocation' => $validated['location'] ?? null,
            'locations' => Location::query()->active()->neighbourhoods()->orderBy('position')->get(),
            'types' => array_keys(self::TYPES),
            'colours' => self::COLOURS,
            'centre' => [
                'lat' => config('marrakech.city.latitude'),
                'lng' => config('marrakech.city.longitude'),
                'zoom' => config('marrakech.city.zoom'),
            ],
            'seo' => $this->seo()->forPage(
                'Marrakech Map: Attractions, Restaurants & Riads',
                'An interactive map of Marrakech showing attractions, activities, restaurants, '
                    .'riads and tour departure points, filterable by type and neighbourhood.',
                route('map'),
            ),
            'schema' => $this->pageSchema($trail),
            'breadcrumbs' => $trail,
        ]);
    }

    /** Cached point feed consumed by the map. */
    public function points(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        $type = isset(self::TYPES[$validated['type'] ?? '']) ? $validated['type'] : null;
        $location = $validated['location'] ?? null;

        $key = 'map:points:'.($type ?? 'all').':'.($location ?? 'all').':'.app()->getLocale();

        $points = Cache::remember($key, 1800, fn (): array => $this->collectPoints($type, $location));

        return response()->json(['points' => $points]);
    }

    /** @return list<array<string, mixed>> */
    private function collectPoints(?string $type, ?string $location): array
    {
        $classes = $type !== null
            ? [$type => self::TYPES[$type]]
            : self::TYPES;

        $points = [];

        foreach ($classes as $key => $class) {
            /** @var ContentModel $probe */
            $probe = new $class;

            $query = $class::query()
                ->published()
                ->with($probe->cardRelations())
                // Anything with its own coordinates, or belonging to an area that has them.
                ->where(function ($q): void {
                    $q->whereNotNull('latitude')
                        ->orWhereHas('location', fn ($l) => $l->whereNotNull('latitude'));
                });

            if ($location !== null) {
                $query->whereHas('location', fn ($q) => $q->where('slug', $location));
            }

            foreach ($query->limit(120)->get() as $item) {
                $lat = $item->latitude ?? $item->location?->latitude;
                $lng = $item->longitude ?? $item->location?->longitude;

                if ($lat === null || $lng === null) {
                    continue;
                }

                $points[] = [
                    'type' => $key,
                    'title' => $item->translatedTitle(),
                    'subtitle' => $item->cardSubtitle(),
                    'url' => $item->url(),
                    'image' => $item->featuredImageUrl('thumb'),
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    // Flagged when the pin is the neighbourhood centre rather than the
                    // venue itself. Inventing exact coordinates for "Riads in the Medina"
                    // would be a fabrication; saying "approximate" is the honest version.
                    'approximate' => $item->latitude === null,
                    'colour' => self::COLOURS[$key],
                ];
            }
        }

        return $points;
    }
}
