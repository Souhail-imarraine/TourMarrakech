<?php

declare(strict_types=1);

namespace App\Domain\Seo\Services;

use App\Domain\Seo\Data\SeoData;
use App\Domain\Seo\Models\SeoMetadata;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Produces the final head for a page by layering, in order of precedence:
 *
 *   1. the editor's SeoMetadata row,
 *   2. values derived from the model itself,
 *   3. site-wide defaults.
 *
 * Because layer 3 always resolves, no page can ship without a title, description and
 * canonical — which is the point: metadata gaps are the most common and most expensive
 * SEO defect, and this makes them structurally impossible rather than a review item.
 */
class SeoResolver
{
    /**
     * @param  array{title?: string, description?: string, image?: string}  $fallbacks
     */
    public function forModel(Model $model, array $fallbacks = []): SeoData
    {
        /** @var SeoMetadata|null $meta */
        $meta = method_exists($model, 'seo')
            ? ($model->relationLoaded('seo') ? $model->seo : $model->seo()->first())
            : null;

        $title = $this->firstFilled(
            $this->translated($meta, 'title'),
            $fallbacks['title'] ?? null,
            $this->modelTitle($model),
        );

        $description = $this->firstFilled(
            $this->translated($meta, 'description'),
            $fallbacks['description'] ?? null,
            $this->modelDescription($model),
            config('marrakech.brand.description'),
        );

        $image = $meta?->og_image
            ?? ($fallbacks['image'] ?? null)
            ?? (method_exists($model, 'featuredImageUrl') ? $model->featuredImageUrl('large') : null)
            ?? asset(config('marrakech.brand.default_share_image'));

        return new SeoData(
            title: $this->decorateTitle($title),
            description: $this->trimDescription($description),
            canonical: $meta?->canonical_url ?: $this->canonicalFor($model),
            robots: $meta?->robotsDirective() ?? 'index, follow',
            ogTitle: $this->translated($meta, 'og_title'),
            ogDescription: $this->translated($meta, 'og_description'),
            ogImage: $image,
            ogType: $model->published_at !== null && $this->isArticle($model) ? 'article' : 'website',
            twitterTitle: $this->translated($meta, 'twitter_title'),
            twitterDescription: $this->translated($meta, 'twitter_description'),
            twitterImage: $meta?->twitter_image,
            publishedTime: $model->published_at?->toAtomString(),
            modifiedTime: ($model->content_updated_at ?? $model->updated_at)?->toAtomString(),
        );
    }

    /** For pages with no model behind them: the homepage, listings, search. */
    public function forPage(string $title, ?string $description = null, ?string $canonical = null, ?string $image = null): SeoData
    {
        return new SeoData(
            title: $this->decorateTitle($title),
            description: $this->trimDescription($description ?? config('marrakech.brand.description')),
            canonical: $canonical ?? url()->current(),
            ogImage: $image ?? asset(config('marrakech.brand.default_share_image')),
        );
    }

    /**
     * Appends the brand suffix only when it still fits inside the display limit —
     * a truncated brand name at the end of a SERP title is worse than none.
     */
    private function decorateTitle(string $title): string
    {
        $suffix = (string) config('marrakech.seo.title_suffix');
        $max = (int) config('marrakech.seo.title_max');

        if ($title === '' || str_contains($title, trim($suffix, ' |'))) {
            return $title;
        }

        return mb_strlen($title.$suffix) <= $max ? $title.$suffix : $title;
    }

    private function trimDescription(string $description): string
    {
        $description = trim(preg_replace('/\s+/', ' ', strip_tags($description)) ?? '');

        return Str::limit($description, (int) config('marrakech.seo.description_max'), '…');
    }

    private function canonicalFor(Model $model): string
    {
        return method_exists($model, 'url') ? $model->url() : url()->current();
    }

    private function isArticle(Model $model): bool
    {
        return method_exists($model, 'contentType') && $model->contentType() === 'post';
    }

    private function modelTitle(Model $model): string
    {
        if (method_exists($model, 'translatedTitle')) {
            return $model->translatedTitle();
        }

        return (string) ($model->title ?? $model->name ?? '');
    }

    private function modelDescription(Model $model): ?string
    {
        foreach (['excerpt', 'short_description', 'description'] as $attribute) {
            $value = $model->getAttribute($attribute);

            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }

    private function translated(?SeoMetadata $meta, string $attribute): ?string
    {
        $value = $meta?->getAttribute($attribute);

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    private function firstFilled(?string ...$candidates): string
    {
        foreach ($candidates as $candidate) {
            if ($candidate !== null && trim($candidate) !== '') {
                return $candidate;
            }
        }

        return (string) config('marrakech.brand.name');
    }
}
