<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Domain\Shared\Models\ContentLink;
use App\Domain\Shared\Models\ContentModel;
use App\Domain\Tours\Models\Tour;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The internal-linking engine of master prompt §13.
 *
 * A page about Jemaa el-Fna should recommend the Medina, the souks, nearby rooftops and
 * food tours without an editor wiring each link by hand — but should still let an editor
 * override the result. So this scores candidates by how they relate to the source
 * (shared category, same neighbourhood, physical proximity, shared tags) and puts any
 * editor-pinned links in front of the computed ones.
 */
class RelatedContentService
{
    /** Content types eligible to appear as recommendations. */
    private const TYPES = [
        Activity::class,
        Place::class,
        Tour::class,
        Restaurant::class,
        Accommodation::class,
        Post::class,
    ];

    /**
     * @return Collection<int, ContentModel>
     */
    public function for(ContentModel $model, ?int $limit = null): Collection
    {
        $limit ??= (int) config('marrakech.related.limit');
        $key = "related:{$model->contentType()}:{$model->getKey()}:{$limit}:".app()->getLocale();

        // Cached as ids rather than serialised models so a later edit to one of the
        // targets is picked up immediately instead of being frozen into the cache.
        $refs = Cache::remember(
            $key,
            (int) config('marrakech.related.cache_ttl'),
            fn (): array => $this->compute($model, $limit)
        );

        return $this->hydrate($refs);
    }

    /** @return list<array{type: string, id: int}> */
    private function compute(ContentModel $model, int $limit): array
    {
        $pinned = $this->pinnedRefs($model);

        if (count($pinned) >= $limit) {
            return array_slice($pinned, 0, $limit);
        }

        $weights = (array) config('marrakech.related.weights');
        $categoryIds = $model->categories()->pluck('categories.id')->all();
        $tagIds = $model->tags()->pluck('tags.id')->all();

        $scored = [];

        foreach (self::TYPES as $class) {
            /** @var ContentModel $probe */
            $probe = new $class;

            $query = $class::query()
                ->published()
                ->with('categories')
                ->select($probe->getTable().'.*')
                ->limit(25);

            // Exclude the source itself.
            if ($class === $model::class) {
                $query->whereKeyNot($model->getKey());
            }

            $this->constrainToRelevance($query, $model, $categoryIds, $tagIds, $probe);

            foreach ($query->get() as $candidate) {
                $score = $this->score($model, $candidate, $categoryIds, $tagIds, $weights);

                if ($score > 0) {
                    $scored[] = ['score' => $score, 'type' => $candidate->contentType(), 'id' => $candidate->getKey()];
                }
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $computed = array_map(
            static fn (array $row): array => ['type' => $row['type'], 'id' => $row['id']],
            $scored
        );

        // Pinned first, then the best computed matches, without duplicates.
        $merged = [];

        foreach ([...$pinned, ...$computed] as $ref) {
            $merged["{$ref['type']}:{$ref['id']}"] = $ref;
        }

        return array_slice(array_values($merged), 0, $limit);
    }

    /**
     * Narrows candidates to those with a plausible relationship before scoring, so this
     * never degrades into loading every published row on the site.
     */
    private function constrainToRelevance(
        Builder $query,
        ContentModel $model,
        array $categoryIds,
        array $tagIds,
        ContentModel $probe,
    ): void {
        $hasGeo = method_exists($probe, 'location') && method_exists($model, 'location');

        $query->where(function (Builder $outer) use ($model, $categoryIds, $tagIds, $hasGeo, $probe): void {
            if ($categoryIds !== []) {
                $outer->orWhereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $categoryIds));
            }

            if ($tagIds !== []) {
                $outer->orWhereHas('tags', fn (Builder $q) => $q->whereIn('tags.id', $tagIds));
            }

            if ($hasGeo && $model->location_id) {
                $outer->orWhere($probe->getTable().'.location_id', $model->location_id);
            }

            // A pillar's cluster and vice versa.
            if ($probe instanceof Post && $model instanceof Post) {
                $outer->orWhere('pillar_id', $model->is_pillar ? $model->getKey() : $model->pillar_id);
            }
        });
    }

    private function score(
        ContentModel $source,
        ContentModel $candidate,
        array $categoryIds,
        array $tagIds,
        array $weights,
    ): int {
        $score = 0;

        $shared = count(array_intersect($categoryIds, $candidate->categories->pluck('id')->all()));
        $score += $shared * (int) ($weights['shared_category'] ?? 0);

        if (($source->location_id ?? null) && $source->location_id === ($candidate->location_id ?? null)) {
            $score += (int) ($weights['same_location'] ?? 0);
        }

        if ($this->within($source, $candidate, (float) config('marrakech.related.radius_km'))) {
            $score += (int) ($weights['proximity'] ?? 0);
        }

        if ($tagIds !== []) {
            $score += (int) ($weights['shared_tag'] ?? 0);
        }

        // Nudge editorially featured items up when scores tie.
        if ($candidate->is_featured) {
            $score += 1;
        }

        return $score;
    }

    private function within(ContentModel $a, ContentModel $b, float $km): bool
    {
        if ($a->latitude === null || $a->longitude === null || $b->latitude === null || $b->longitude === null) {
            return false;
        }

        $earthRadius = 6371.0;
        $dLat = deg2rad((float) $b->latitude - (float) $a->latitude);
        $dLon = deg2rad((float) $b->longitude - (float) $a->longitude);

        $h = sin($dLat / 2) ** 2
            + cos(deg2rad((float) $a->latitude)) * cos(deg2rad((float) $b->latitude)) * sin($dLon / 2) ** 2;

        return $earthRadius * 2 * asin(min(1.0, sqrt($h))) <= $km;
    }

    /** @return list<array{type: string, id: int}> */
    private function pinnedRefs(ContentModel $model): array
    {
        return ContentLink::query()
            ->where('source_type', $model->getMorphClass())
            ->where('source_id', $model->getKey())
            ->where('is_pinned', true)
            ->orderBy('position')
            ->get(['target_type', 'target_id'])
            ->map(static fn (ContentLink $link): array => [
                'type' => $link->target_type,
                'id' => (int) $link->target_id,
            ])
            ->all();
    }

    /**
     * Loads the referenced models grouped by type — one query per type rather than one
     * per item — and restores the ranked order.
     *
     * @param  list<array{type: string, id: int}>  $refs
     * @return Collection<int, ContentModel>
     */
    private function hydrate(array $refs): Collection
    {
        $byType = [];

        foreach ($refs as $ref) {
            $byType[$ref['type']][] = $ref['id'];
        }

        $loaded = [];

        foreach ($byType as $type => $ids) {
            $class = Relation::getMorphedModel($type);

            if ($class === null || ! class_exists($class)) {
                continue;
            }

            $with = ['categories', ...(new $class)->cardRelations()];

            foreach ($class::query()->whereKey($ids)->with($with)->get() as $model) {
                $loaded["{$type}:{$model->getKey()}"] = $model;
            }
        }

        return collect($refs)
            ->map(static fn (array $ref) => $loaded["{$ref['type']}:{$ref['id']}"] ?? null)
            ->filter()
            ->values();
    }
}
