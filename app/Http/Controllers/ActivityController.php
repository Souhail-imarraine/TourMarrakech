<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Activities\Models\Activity;
use App\Domain\Catalog\Models\Category;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\RelatedContentService;
use Illuminate\Contracts\View\View;

class ActivityController extends Controller
{
    use BuildsPageMetadata;

    public function index(): View
    {
        $activities = Activity::query()
            ->published()
            ->with(['categories.parent', 'location'])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->paginate(12)
            ->withQueryString();

        $trail = $this->trail(['Things to do', null]);

        return view('pages.activities.index', [
            'activities' => $activities,
            'categories' => Category::query()->active()->ofType('activity')->roots()->orderBy('position')->get(),
            'audiences' => config('marrakech.audiences'),
            'heading' => 'Things to Do in Marrakech',
            'intro' => 'Every experience below is a real, verifiable thing you can do in Marrakech — '
                .'from the palaces of the Medina to the dunes of Agafay.',
            'seo' => $this->seo()->forPage(
                'Things to Do in Marrakech: 25 Best Activities & Experiences',
                'The best things to do in Marrakech, from Jemaa el-Fna and the souks to Agafay '
                    .'desert trips, cooking classes and hammams. Practical prices and opening hours.',
                route('activities.index'),
            ),
            'schema' => $this->listingSchema($trail, $activities->getCollection(), 'Things to do in Marrakech'),
            'breadcrumbs' => $trail,
        ]);
    }

    /** Audience landing pages: /things-to-do/families, /couples, /budget, /luxury, /free (§11). */
    public function audience(string $audience): View
    {
        $label = config("marrakech.audiences.{$audience}");

        $activities = Activity::query()
            ->published()
            ->forAudience($audience)
            ->with(['categories.parent', 'location'])
            ->orderByDesc('is_featured')
            ->paginate(12);

        $trail = $this->trail(['Things to do', route('activities.index')], [$label, null]);

        return view('pages.activities.index', [
            'activities' => $activities,
            'categories' => Category::query()->active()->ofType('activity')->roots()->orderBy('position')->get(),
            'audiences' => config('marrakech.audiences'),
            'activeAudience' => $audience,
            'heading' => $label,
            'intro' => $this->audienceIntro($audience),
            'seo' => $this->seo()->forPage(
                $label,
                "Hand-picked {$label} — with real prices, opening hours and practical advice for planning your visit.",
                route('activities.audience', $audience),
            ),
            'schema' => $this->listingSchema($trail, $activities->getCollection(), $label),
            'breadcrumbs' => $trail,
        ]);
    }

    public function category(Category $category): View
    {
        abort_unless($category->is_active, 404);

        $activities = Activity::query()
            ->published()
            ->whereHas('categories', fn ($q) => $q->whereKey($category->getKey()))
            ->with(['categories.parent', 'location'])
            ->paginate(12);

        $name = $category->getTranslation('name', app()->getLocale(), true);
        $trail = $this->trail(['Things to do', route('activities.index')], [$name, null]);

        return view('pages.activities.index', [
            'activities' => $activities,
            'categories' => Category::query()->active()->ofType('activity')->roots()->orderBy('position')->get(),
            'audiences' => config('marrakech.audiences'),
            'activeCategory' => $category,
            'heading' => "{$name} in Marrakech",
            'intro' => $category->getTranslation('short_description', app()->getLocale(), true),
            'seo' => $this->seo()->forModel($category, [
                'title' => "{$name} in Marrakech",
                'description' => "The best {$name} experiences in Marrakech, with prices, durations and booking details.",
            ]),
            'schema' => $this->listingSchema($trail, $activities->getCollection(), $name),
            'breadcrumbs' => $trail,
        ]);
    }

    public function show(Activity $activity, RelatedContentService $related): View
    {
        abort_unless($activity->isPublished(), 404);

        $activity->load(['categories.parent', 'location', 'faqs', 'seo']);

        $category = $activity->primaryCategory();

        $crumbs = [['Things to do', route('activities.index')]];

        if ($category !== null) {
            $crumbs[] = [$category->getTranslation('name', app()->getLocale(), true), $category->url()];
        }

        $crumbs[] = [$activity->translatedTitle(), null];

        $trail = $this->trail(...$crumbs);

        return view('pages.activities.show', [
            'activity' => $activity,
            'related' => $related->for($activity),
            'seo' => $this->metaFor($activity),
            'schema' => $this->pageSchema($trail, $activity),
            'breadcrumbs' => $trail,
        ]);
    }

    private function audienceIntro(string $audience): string
    {
        return match ($audience) {
            'families' => 'Activities that genuinely work with children in tow — short enough to hold '
                .'attention, and with shade, seating and somewhere to eat nearby.',
            'couples' => 'Quieter corners, rooftop dinners and gardens away from the crowds.',
            'budget' => 'Everything here is free or under €25, including several of the best things '
                .'the city has to offer.',
            'luxury' => 'Private guides, spa rituals and desert dinners, for when the budget is not the constraint.',
            'free' => 'You can spend a rewarding day in Marrakech without paying an entry fee. These are the best free options.',
            default => '',
        };
    }
}
