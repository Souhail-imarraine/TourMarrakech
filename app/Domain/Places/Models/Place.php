<?php

declare(strict_types=1);

namespace App\Domain\Places\Models;

use App\Domain\Shared\Concerns\HasGeo;
use App\Domain\Shared\Models\ContentModel;
use Illuminate\Support\Str;

class Place extends ContentModel
{
    use HasGeo;

    protected $guarded = ['id'];

    public array $translatable = [
        'title', 'short_description', 'description', 'history',
        'visitor_tips', 'accessibility', 'best_time_to_visit', 'admission_notes',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'opening_hours' => 'array',
            'admission_price' => 'decimal:2',
            'rating' => 'float',
            'price_checked_at' => 'date',
            'verified_at' => 'date',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_free' => 'boolean',
            'is_family_friendly' => 'boolean',
        ];
    }

    public function contentType(): string
    {
        return 'place';
    }

    public function url(): string
    {
        return route('places.show', $this->slug);
    }

    public function defaultSchemaType(): string
    {
        return 'TouristAttraction';
    }

    protected function searchableAttributes(): array
    {
        return ['title', 'short_description', 'description', 'history', 'visitor_tips'];
    }

    public function cardSubtitle(): ?string
    {
        return Str::headline($this->place_type);
    }
}
