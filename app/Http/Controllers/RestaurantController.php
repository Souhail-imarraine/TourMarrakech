<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Dining\Models\Restaurant;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\RelatedContentService;
use Illuminate\Contracts\View\View;

class RestaurantController extends Controller
{
    use BuildsPageMetadata;

    public function index(): View
    {
        $restaurants = Restaurant::query()
            ->published()
            ->with(['location', 'categories.parent'])
            ->orderByDesc('is_featured')
            ->paginate(12);

        $trail = $this->trail(['Food & restaurants', null]);

        return view('pages.restaurants.index', [
            'restaurants' => $restaurants,
            'seo' => $this->seo()->forPage(
                'Best Restaurants in Marrakech: Where to Eat in 2026',
                'Where to eat in Marrakech, from Jemaa el-Fna street food to Medina rooftops '
                    .'and Gueliz dining rooms, with price ranges and booking advice.',
                route('restaurants.index'),
            ),
            'schema' => $this->listingSchema($trail, $restaurants->getCollection(), 'Restaurants in Marrakech'),
            'breadcrumbs' => $trail,
        ]);
    }

    public function show(Restaurant $restaurant, RelatedContentService $related): View
    {
        abort_unless($restaurant->isPublished(), 404);

        $restaurant->load(['location', 'categories.parent', 'faqs', 'seo']);

        $trail = $this->trail(
            ['Food & restaurants', route('restaurants.index')],
            [$restaurant->translatedTitle(), null],
        );

        return view('pages.restaurants.show', [
            'restaurant' => $restaurant,
            'related' => $related->for($restaurant),
            'seo' => $this->metaFor($restaurant),
            'schema' => $this->pageSchema($trail, $restaurant),
            'breadcrumbs' => $trail,
        ]);
    }
}
