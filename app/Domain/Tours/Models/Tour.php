<?php

declare(strict_types=1);

namespace App\Domain\Tours\Models;

use App\Domain\Catalog\Models\Location;
use App\Domain\Shared\Concerns\HasGeo;
use App\Domain\Shared\Models\ContentModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tour extends ContentModel
{
    use HasGeo;

    protected $guarded = ['id'];

    public array $translatable = [
        'title', 'short_description', 'description', 'included', 'excluded', 'cancellation_policy',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'opening_hours' => 'array',
            'languages' => 'array',
            'price_from' => 'decimal:2',
            'price_to' => 'decimal:2',
            'rating' => 'float',
            'price_checked_at' => 'date',
            'verified_at' => 'date',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'has_free_cancellation' => 'boolean',
            'has_hotel_pickup' => 'boolean',
            'is_family_friendly' => 'boolean',
            'is_luxury' => 'boolean',
        ];
    }

    public function contentType(): string
    {
        return 'tour';
    }

    public function url(): string
    {
        return route('tours.show', $this->slug);
    }

    public function defaultSchemaType(): string
    {
        return 'TouristTrip';
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TourStop::class)->orderBy('day')->orderBy('position');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function scopeDayTrips(Builder $query): Builder
    {
        return $query->where('tour_type', 'day_trip');
    }

    /** Cards eager-load the destination, so it is safe to read here. */
    public function cardRelations(): array
    {
        return [...parent::cardRelations(), 'destination'];
    }

    public function cardSubtitle(): ?string
    {
        $destination = $this->relationLoaded('destination') ? $this->destination : null;

        return $destination
            ? $destination->getTranslation('name', app()->getLocale(), true)
            : Str::headline($this->tour_type);
    }

    public function durationLabel(): ?string
    {
        if ($this->duration_days > 1) {
            return $this->duration_days.' days';
        }

        return $this->duration_minutes ? intdiv($this->duration_minutes, 60).' hours' : null;
    }
}
