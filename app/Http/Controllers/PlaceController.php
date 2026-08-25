<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Places\Models\Place;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\RelatedContentService;
use Illuminate\Contracts\View\View;

class PlaceController extends Controller
{
    use BuildsPageMetadata;

    public function index(): View
    {
        $places = Place::query()
            ->published()
            ->with(['location', 'categories.parent'])
            ->orderByDesc('is_featured')
            ->paginate(12);

        $trail = $this->trail(['Places to visit', null]);

        return view('pages.places.index', [
            'places' => $places,
            'seo' => $this->seo()->forPage(
                'Best Places to Visit in Marrakech: Top Attractions & Landmarks',
                'The palaces, gardens, museums and squares worth your time in Marrakech, '
                    .'with current admission prices, opening hours and how long to allow.',
                route('places.index'),
            ),
            'schema' => $this->listingSchema($trail, $places->getCollection(), 'Places to visit in Marrakech'),
            'breadcrumbs' => $trail,
        ]);
    }

    public function show(Place $place, RelatedContentService $related): View
    {
        abort_unless($place->isPublished(), 404);

        $place->load(['location', 'categories.parent', 'faqs', 'seo']);

        $trail = $this->trail(
            ['Places to visit', route('places.index')],
            [$place->translatedTitle(), null],
        );

        return view('pages.places.show', [
            'place' => $place,
            'related' => $related->for($place),
            'nearby' => $place->hasCoordinates()
                ? Place::query()
                    ->published()
                    ->with('location')
                    ->whereKeyNot($place->getKey())
                    ->nearby((float) $place->latitude, (float) $place->longitude, 1.5)
                    ->limit(4)
                    ->get()
                : collect(),
            'seo' => $this->metaFor($place),
            'schema' => $this->pageSchema($trail, $place),
            'breadcrumbs' => $trail,
        ]);
    }
}
