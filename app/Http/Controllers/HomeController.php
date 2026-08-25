<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Places\Models\Place;
use App\Domain\Tours\Models\Tour;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    use BuildsPageMetadata;

    public function __invoke(): View
    {
        // The homepage is the most-hit and most performance-sensitive page on the site,
        // so its query set is cached as a block and invalidated by the content observer
        // rather than being recomputed per visitor (§34).
        $sections = Cache::remember('home:sections:'.app()->getLocale(), 1800, fn (): array => [
            'categories' => Category::query()
                ->active()
                ->ofType('activity')
                ->roots()
                ->orderBy('position')
                ->limit(9)
                ->get(),

            'activities' => Activity::query()
                ->published()
                ->with(['categories.parent', 'location'])
                ->orderByDesc('is_featured')
                ->orderByDesc('published_at')
                ->limit(10)
                ->get(),

            'tours' => Tour::query()
                ->published()
                ->with(['location', 'destination'])
                ->orderByDesc('is_featured')
                ->limit(4)
                ->get(),

            'places' => Place::query()
                ->published()
                ->with(['location', 'categories.parent'])
                ->orderByDesc('is_featured')
                ->limit(8)
                ->get(),

            'guides' => Post::query()
                ->published()
                ->pillars()
                ->with(['category', 'author'])
                ->limit(4)
                ->get(),

            'posts' => Post::query()
                ->published()
                ->with(['category', 'author'])
                ->latest('published_at')
                ->limit(3)
                ->get(),

            // Options for the hero search bar's location filter.
            'searchLocations' => Location::query()
                ->active()
                ->whereIn('type', ['neighbourhood', 'destination'])
                ->orderBy('type')
                ->orderBy('position')
                ->get(),
        ]);

        // Map pins come from anything with coordinates; kept separate from the cached
        // block because the map is lazy-initialised and does not block first paint.
        $mapPoints = Cache::remember('home:map-points', 1800, fn (): array => $this->mapPoints());

        $seo = $this->seo()->forPage(
            'Things to Do in Marrakech: Activities, Tours & Travel Guide',
            'Discover the best things to do in Marrakech: top attractions, guided tours, day trips, '
                .'restaurants and riads, with practical advice from a local travel guide.',
            route('home'),
        );

        return view('pages.home', [
            'seo' => $seo,
            'schema' => $this->pageSchema($this->trail()),
            'breadcrumbs' => [],
            'mapPoints' => $mapPoints,
            ...$sections,
        ]);
    }

    /** @return list<array{lat: float, lng: float, title: string, url: string, type: string}> */
    private function mapPoints(): array
    {
        $points = [];

        foreach ([Place::class, Activity::class] as $class) {
            foreach ($class::query()->published()->whereNotNull('latitude')->limit(40)->get() as $item) {
                $points[] = [
                    'lat' => (float) $item->latitude,
                    'lng' => (float) $item->longitude,
                    'title' => $item->translatedTitle(),
                    'url' => $item->url(),
                    'type' => $item->contentType(),
                ];
            }
        }

        return $points;
    }
}
