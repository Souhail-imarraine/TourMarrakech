<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Catalog\Models\Category;
use App\Domain\Tours\Models\Tour;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\RelatedContentService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class TourController extends Controller
{
    use BuildsPageMetadata;

    public function index(): View
    {
        return $this->listing(
            Tour::query()->published(),
            heading: 'Tours & Excursions from Marrakech',
            title: 'Best Tours & Excursions from Marrakech (2026 Guide)',
            description: 'Day trips and multi-day tours from Marrakech: Atlas Mountains, Agafay desert, '
                .'Essaouira, Ouzoud waterfalls and Ait Ben Haddou, with durations and indicative prices.',
            url: route('tours.index'),
            crumbLabel: 'Tours & excursions',
        );
    }

    public function dayTrips(): View
    {
        return $this->listing(
            Tour::query()->published()->dayTrips(),
            heading: 'Day Trips from Marrakech',
            title: 'Best Day Trips from Marrakech: 8 Trips Worth Taking',
            description: 'The day trips from Marrakech that are actually worth the early start — '
                .'how long each takes, what it costs and who it suits.',
            url: route('tours.dayTrips'),
            crumbLabel: 'Day trips',
        );
    }

    public function category(Category $category): View
    {
        abort_unless($category->is_active, 404);

        $name = $category->getTranslation('name', app()->getLocale(), true);

        return $this->listing(
            Tour::query()->published()->whereHas('categories', fn ($q) => $q->whereKey($category->getKey())),
            heading: "{$name} Tours from Marrakech",
            title: "{$name} Tours from Marrakech",
            description: "Guided {$name} tours and excursions departing Marrakech.",
            url: route('tours.category', $category->slug),
            crumbLabel: $name,
        );
    }

    public function show(Tour $tour, RelatedContentService $related): View
    {
        abort_unless($tour->isPublished(), 404);

        $tour->load(['location', 'destination', 'categories.parent', 'faqs', 'seo', 'stops.place']);

        $trail = $this->trail(
            ['Tours & excursions', route('tours.index')],
            [$tour->translatedTitle(), null],
        );

        return view('pages.tours.show', [
            'tour' => $tour,
            'related' => $related->for($tour),
            'seo' => $this->metaFor($tour),
            'schema' => $this->pageSchema($trail, $tour),
            'breadcrumbs' => $trail,
        ]);
    }

    private function listing(
        Builder $query,
        string $heading,
        string $title,
        string $description,
        string $url,
        string $crumbLabel,
    ): View {
        $tours = $query
            ->with(['location', 'destination'])
            ->orderByDesc('is_featured')
            ->paginate(12);

        $trail = $this->trail([$crumbLabel, null]);

        return view('pages.tours.index', [
            'tours' => $tours,
            'heading' => $heading,
            'seo' => $this->seo()->forPage($title, $description, $url),
            'schema' => $this->listingSchema($trail, $tours->getCollection(), $heading),
            'breadcrumbs' => $trail,
        ]);
    }
}
