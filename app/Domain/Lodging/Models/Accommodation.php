<?php

declare(strict_types=1);

namespace App\Domain\Lodging\Models;

use App\Domain\Shared\Concerns\HasGeo;
use App\Domain\Shared\Models\ContentModel;
use Illuminate\Database\Eloquent\Builder;

/**
 * Riads, hotels and other lodgings.
 *
 * `kind` discriminates rather than separate tables — see the accommodations migration
 * for why. Public routes stay separate: /riads and /hotels both read this model.
 */
class Accommodation extends ContentModel
{
    use HasGeo;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'short_description', 'description'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'opening_hours' => 'array',
            'amenities' => 'array',
            'price_per_night_from' => 'decimal:2',
            'rating' => 'float',
            'star_rating' => 'integer',
            'price_checked_at' => 'date',
            'verified_at' => 'date',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'has_pool' => 'boolean',
            'has_spa' => 'boolean',
            'has_restaurant' => 'boolean',
            'has_rooftop' => 'boolean',
            'is_family_friendly' => 'boolean',
            'is_luxury' => 'boolean',
        ];
    }

    public function contentType(): string
    {
        return 'accommodation';
    }

    /** Riads keep their own URL space because that is how people search for them. */
    public function url(): string
    {
        return $this->kind === 'riad'
            ? route('riads.show', $this->slug)
            : route('hotels.show', $this->slug);
    }

    public function defaultSchemaType(): string
    {
        return match ($this->kind) {
            'hotel' => 'Hotel',
            'apartment' => 'Apartment',
            default => 'LodgingBusiness',
        };
    }

    public function typeLabel(): string
    {
        return match ($this->kind) {
            'riad' => 'Riad',
            'hotel' => 'Hotel',
            'guesthouse' => 'Guesthouse',
            'villa' => 'Villa',
            default => 'Apartment',
        };
    }

    public function cardSubtitle(): ?string
    {
        return $this->typeLabel();
    }

    public function scopeRiads(Builder $query): Builder
    {
        return $query->where('kind', 'riad');
    }

    public function scopeHotels(Builder $query): Builder
    {
        return $query->whereIn('kind', ['hotel', 'guesthouse', 'villa', 'apartment']);
    }
}
