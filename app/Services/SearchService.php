<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Events\Models\Event;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Domain\Shared\Models\ContentModel;
use App\Domain\Tours\Models\Tour;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Site-wide search across every content type (master prompt §14).
 *
 * Uses the FULLTEXT index on the denormalised `search_text` column with relevance
 * ranking, falling back to LIKE for the short or partial terms that MySQL boolean mode
 * handles badly (its default minimum word length is four characters, so "spa" or "ourika"
 * typed halfway would otherwise return nothing).
 *
 * Deliberately not Scout-backed yet: the interface here — a term, a type filter and a
 * ranked Collection — is the same one a Scout driver would satisfy, so moving to
 * Meilisearch later is a swap inside this class rather than a change to its callers.
 */
class SearchService
{
    private const TYPES = [
        'activity' => Activity::class,
        'place' => Place::class,
        'tour' => Tour::class,
        'restaurant' => Restaurant::class,
        'accommodation' => Accommodation::class,
        'event' => Event::class,
        'post' => Post::class,
    ];

    /**
     * @param  list<string>  $types  Restrict to these content types; empty means all.
     * @param  array{location?: string|null, date?: string|null, audience?: string|null, max_price?: int|null}  $filters
     * @return Collection<int, ContentModel>
     */
    public function search(string $term, array $types = [], array $filters = [], int $perType = 12): Collection
    {
        $term = trim($term);
        $filters = array_filter($filters, static fn ($value) => $value !== null && $value !== '');

        // With no term, filters alone are still a valid query ("everything in the Medina").
        if (mb_strlen($term) < 2 && $filters === []) {
            return collect();
        }

        $classes = $types === []
            ? self::TYPES
            : array_intersect_key(self::TYPES, array_flip($types));

        $results = collect();

        foreach ($classes as $class) {
            $results = $results->concat($this->searchType($class, $term, $filters, $perType));
        }

        return $results->sortByDesc('search_relevance')->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, ContentModel>
     */
    private function searchType(string $class, string $term, array $filters, int $limit): Collection
    {
        /** @var ContentModel $probe */
        $probe = new $class;
        $table = $probe->getTable();

        $query = $class::query()
            ->published()
            ->with($probe->cardRelations())
            ->select("{$table}.*");

        if (mb_strlen($term) >= 2) {
            $query
                ->selectRaw(
                    "MATCH({$table}.search_text) AGAINST (? IN NATURAL LANGUAGE MODE) AS search_relevance",
                    [$term]
                )
                ->where(function (Builder $inner) use ($table, $term): void {
                    $inner->whereRaw(
                        "MATCH({$table}.search_text) AGAINST (? IN NATURAL LANGUAGE MODE)",
                        [$term]
                    )->orWhere("{$table}.search_text", 'like', '%'.$this->escapeLike($term).'%');
                })
                ->orderByDesc('search_relevance');
        } else {
            // Filter-only queries have no relevance score to sort by.
            $query->selectRaw('0 AS search_relevance')->orderByDesc('is_featured');
        }

        $this->applyFilters($query, $probe, $filters);

        return $query->limit($limit)->get();
    }

    /** @param array<string, mixed> $filters */
    private function applyFilters(Builder $query, ContentModel $probe, array $filters): void
    {
        $table = $probe->getTable();

        if (isset($filters['location']) && method_exists($probe, 'location')) {
            $query->whereHas('location', fn (Builder $q) => $q->where('slug', $filters['location']));
        }

        if (isset($filters['category'])) {
            $query->whereHas('categories', fn (Builder $q) => $q->where('slug', $filters['category']));
        }

        if (isset($filters['max_price']) && $this->hasColumn($table, 'price_from')) {
            $query->where(function (Builder $q) use ($table, $filters): void {
                $q->where("{$table}.price_from", '<=', (int) $filters['max_price'])
                    ->orWhereNull("{$table}.price_from");
            });
        }

        if (isset($filters['audience'])) {
            $column = match ($filters['audience']) {
                'families' => 'is_family_friendly',
                'couples' => 'is_romantic',
                'luxury' => 'is_luxury',
                'free' => 'is_free',
                default => null,
            };

            if ($column !== null && $this->hasColumn($table, $column)) {
                $query->where("{$table}.{$column}", true);
            }
        }

        // A visit date only narrows things that actually happen on a date.
        if (isset($filters['date']) && $this->hasColumn($table, 'starts_at')) {
            $query->whereDate("{$table}.starts_at", '<=', $filters['date'])
                ->where(function (Builder $q) use ($table, $filters): void {
                    $q->whereDate("{$table}.ends_at", '>=', $filters['date'])
                        ->orWhereNull("{$table}.ends_at");
                });
        }
    }

    /**
     * Not every content type has every filterable column — posts have no price, places no
     * start date — so filters are applied only where they mean something. Results are
     * memoised per request because this runs once per type per search.
     *
     * @var array<string, bool>
     */
    private array $columnCache = [];

    private function hasColumn(string $table, string $column): bool
    {
        return $this->columnCache["{$table}.{$column}"] ??= Schema::hasColumn($table, $column);
    }

    /** @return array<string, int> */
    public function countsByType(string $term): array
    {
        return $this->search($term, [], 50)
            ->groupBy(static fn (ContentModel $model): string => $model->contentType())
            ->map->count()
            ->all();
    }

    /** Prevents user-supplied % and _ from turning into wildcards. */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }
}
