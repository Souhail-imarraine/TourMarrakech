<?php

declare(strict_types=1);

namespace App\Domain\Dining\Models;

use App\Domain\Shared\Concerns\HasGeo;
use App\Domain\Shared\Models\ContentModel;
use Illuminate\Support\Str;

class Restaurant extends ContentModel
{
    use HasGeo;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'short_description', 'description', 'signature_dishes'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'opening_hours' => 'array',
            'cuisines' => 'array',
            'dietary_options' => 'array',
            'meal_types' => 'array',
            'price_from' => 'decimal:2',
            'price_to' => 'decimal:2',
            'rating' => 'float',
            'price_checked_at' => 'date',
            'verified_at' => 'date',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'serves_alcohol' => 'boolean',
            'has_terrace' => 'boolean',
            'accepts_reservations' => 'boolean',
            'is_family_friendly' => 'boolean',
            'is_romantic' => 'boolean',
        ];
    }

    public function contentType(): string
    {
        return 'restaurant';
    }

    public function url(): string
    {
        return route('restaurants.show', $this->slug);
    }

    public function defaultSchemaType(): string
    {
        return 'Restaurant';
    }

    public function cardSubtitle(): ?string
    {
        // The cuisine is what a reader actually wants to know at a glance.
        return $this->cuisines[0] ?? Str::headline($this->venue_type);
    }

    /** schema.org priceRange expects the $-style notation rather than our enum. */
    public function priceRangeSymbol(): ?string
    {
        return match ($this->price_range) {
            'budget' => '$',
            'moderate' => '$$',
            'upscale' => '$$$',
            'fine_dining' => '$$$$',
            default => null,
        };
    }
}
