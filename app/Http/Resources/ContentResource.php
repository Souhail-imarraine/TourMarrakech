<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Shared\Models\ContentModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One representation for every content type (master prompt §35).
 *
 * Type-specific fields are merged in rather than branched on, so a future mobile app or
 * React front end can render a mixed feed without knowing what each item is.
 *
 * @mixin ContentModel
 */
class ContentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'type' => $this->contentType(),
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->translatedTitle(),
            'summary' => $this->short_description,
            'url' => $this->url(),
            'image' => $this->featuredImageUrl('medium'),
            'is_featured' => (bool) $this->is_featured,
            'published_at' => $this->published_at?->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),

            // Null unless real verified reviews exist — the API never reports a rating
            // the site itself would not display (§12).
            'rating' => $this->rating,
            'review_count' => $this->review_count,

            'price' => $this->when(
                $this->price_from !== null || $this->price_per_night_from !== null,
                fn (): array => [
                    'from' => (float) ($this->price_from ?? $this->price_per_night_from),
                    'currency' => $this->currency ?? 'EUR',
                    'checked_at' => $this->price_checked_at?->toDateString(),
                ]
            ),

            'location' => $this->whenLoaded('location', fn (): ?array => $this->location ? [
                'slug' => $this->location->slug,
                'name' => $this->location->getTranslation('name', app()->getLocale(), true),
                'latitude' => $this->location->latitude,
                'longitude' => $this->location->longitude,
            ] : null),

            'coordinates' => $this->when(
                $this->latitude !== null,
                fn (): array => ['latitude' => (float) $this->latitude, 'longitude' => (float) $this->longitude]
            ),

            'categories' => $this->whenLoaded(
                'categories',
                fn () => $this->categories->map(fn ($category): array => [
                    'slug' => $category->slug,
                    'name' => $category->getTranslation('name', app()->getLocale(), true),
                ])->values()
            ),
        ];
    }
}
