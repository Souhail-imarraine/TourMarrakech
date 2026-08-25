<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Domain\Seo\Data\SeoData;
use App\Domain\Seo\Services\SchemaBuilder;
use App\Domain\Seo\Services\SeoResolver;
use App\Domain\Shared\Models\ContentModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Gives every page the same three things — resolved metadata, a breadcrumb trail and a
 * JSON-LD graph — so no controller has to remember to build them and no page can go out
 * without them.
 */
trait BuildsPageMetadata
{
    protected function seo(): SeoResolver
    {
        return app(SeoResolver::class);
    }

    protected function schema(): SchemaBuilder
    {
        return app(SchemaBuilder::class);
    }

    /**
     * @param  list<array{name: string, url: string|null}>  $trail
     */
    protected function pageSchema(array $trail, ?Model $model = null, array $extraNodes = []): array
    {
        $builder = $this->schema();

        $nodes = [
            $builder->organization(),
            $builder->website(),
            $builder->breadcrumbs($trail),
        ];

        if ($model !== null) {
            $nodes[] = $builder->forModel($model);

            if (method_exists($model, 'faqs')) {
                $faqs = $model->relationLoaded('faqs') ? $model->faqs : $model->faqs()->get();
                $nodes[] = $builder->faqPage($faqs);
            }
        }

        return $builder->graph([...$nodes, ...$extraNodes]);
    }

    /**
     * @param  Collection<int, ContentModel>  $items
     * @param  list<array{name: string, url: string|null}>  $trail
     */
    protected function listingSchema(array $trail, Collection $items, string $listName): array
    {
        return $this->pageSchema($trail, null, [$this->schema()->itemList($items, $listName)]);
    }

    /** @return list<array{name: string, url: string|null}> */
    protected function trail(array ...$crumbs): array
    {
        return [
            ['name' => 'Home', 'url' => route('home')],
            ...array_map(
                static fn (array $c): array => ['name' => $c[0], 'url' => $c[1] ?? null],
                $crumbs
            ),
        ];
    }

    protected function metaFor(Model $model, array $fallbacks = []): SeoData
    {
        return $this->seo()->forModel($model, $fallbacks);
    }
}
