<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Activities\Models\Activity;
use App\Domain\Catalog\Models\Location;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use Illuminate\Contracts\View\View;

/**
 * Neighbourhood and destination guides — /marrakech/medina, /marrakech/gueliz and so on
 * (master prompt §42).
 *
 * These are only worth indexing when they carry real content, so a location with no
 * description and nothing attached to it 404s rather than becoming a thin page.
 */
class LocationController extends Controller
{
    use BuildsPageMetadata;

    public function __invoke(Location $location): View
    {
        abort_unless($location->is_active, 404);

        $location->load('seo');

        $places = Place::query()->published()->where('location_id', $location->id)
            ->with(['location', 'categories.parent'])->limit(8)->get();
        $activities = Activity::query()->published()->where('location_id', $location->id)
            ->with(['location', 'categories.parent'])->limit(8)->get();
        $restaurants = Restaurant::query()->published()->where('location_id', $location->id)
            ->with(['location', 'categories.parent'])->limit(6)->get();
        $stays = Accommodation::query()->published()->where('location_id', $location->id)
            ->with(['location', 'categories.parent'])->limit(6)->get();

        $description = $location->getTranslation('description', app()->getLocale(), true);
        $hasContent = trim(strip_tags((string) $description)) !== ''
            || $places->isNotEmpty()
            || $activities->isNotEmpty();

        abort_unless($hasContent, 404);

        $name = $location->getTranslation('name', app()->getLocale(), true);
        $trail = $this->trail(['Marrakech', route('home')], [$name, null]);

        return view('pages.locations.show', [
            'location' => $location,
            'places' => $places,
            'activities' => $activities,
            'restaurants' => $restaurants,
            'stays' => $stays,
            'seo' => $this->seo()->forModel($location, [
                'title' => "{$name}, Marrakech: Neighbourhood Guide",
                'description' => $location->getTranslation('short_description', app()->getLocale(), true)
                    ?: "What to see, eat and do in {$name}, Marrakech.",
            ]),
            'schema' => $this->pageSchema($trail),
            'breadcrumbs' => $trail,
        ]);
    }
}
