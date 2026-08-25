<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Events\Models\Event;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Domain\Shared\Models\ContentModel;
use App\Domain\Tours\Models\Tour;
use App\Http\Controllers\Controller;
use App\Http\Resources\ContentResource;
use App\Services\SearchService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Read-only public API (master prompt §35).
 *
 * Read-only by design for now: writes go through the admin panel, and exposing mutation
 * endpoints before the partner authentication model exists would be a security surface
 * with no consumer.
 */
class ContentController extends Controller
{
    private const TYPES = [
        'activities' => Activity::class,
        'places' => Place::class,
        'tours' => Tour::class,
        'restaurants' => Restaurant::class,
        'accommodations' => Accommodation::class,
        'events' => Event::class,
        'posts' => Post::class,
    ];

    public function index(Request $request, string $type): AnonymousResourceCollection
    {
        abort_unless(isset(self::TYPES[$type]), 404, "Unknown content type [{$type}].");

        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:recent,price_asc,price_desc,title'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        /** @var class-string<ContentModel> $class */
        $class = self::TYPES[$type];
        $probe = new $class;

        $query = $class::query()
            ->published()
            ->with([...$probe->cardRelations(), 'categories']);

        if ($category = $validated['category'] ?? null) {
            $query->whereHas('categories', fn (Builder $q) => $q->where('slug', $category));
        }

        if (($location = $validated['location'] ?? null) && method_exists($probe, 'location')) {
            $query->whereHas('location', fn (Builder $q) => $q->where('slug', $location));
        }

        if (array_key_exists('featured', $validated)) {
            $query->where('is_featured', (bool) $validated['featured']);
        }

        $this->applySort($query, $validated['sort'] ?? 'recent', $probe);

        return ContentResource::collection(
            $query->paginate($validated['per_page'] ?? 20)->withQueryString()
        );
    }

    public function show(string $type, string $slug): ContentResource
    {
        abort_unless(isset(self::TYPES[$type]), 404, "Unknown content type [{$type}].");

        /** @var class-string<ContentModel> $class */
        $class = self::TYPES[$type];

        $model = $class::query()
            ->published()
            ->with([...(new $class)->cardRelations(), 'categories', 'faqs'])
            ->where('slug', $slug)
            ->firstOrFail();

        return new ContentResource($model);
    }

    public function search(Request $request, SearchService $search): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:120'],
            'type' => ['nullable', 'string', 'in:activity,place,tour,restaurant,accommodation,event,post'],
        ]);

        $results = $search->search(
            $validated['q'],
            isset($validated['type']) ? [$validated['type']] : [],
        );

        return ContentResource::collection($results);
    }

    private function applySort(Builder $query, string $sort, ContentModel $probe): void
    {
        // Not every content type has a price column, so price sorts are ignored where
        // they make no sense rather than producing an SQL error.
        $hasPrice = in_array('price_from', $probe->getFillable(), true)
            || $probe->getConnection()->getSchemaBuilder()->hasColumn($probe->getTable(), 'price_from');

        match ($sort) {
            'price_asc' => $hasPrice ? $query->orderByRaw('price_from IS NULL, price_from ASC') : $query->latest('published_at'),
            'price_desc' => $hasPrice ? $query->orderByDesc('price_from') : $query->latest('published_at'),
            'title' => $query->orderBy('slug'),
            default => $query->orderByDesc('is_featured')->latest('published_at'),
        };
    }
}
