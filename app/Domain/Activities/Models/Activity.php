<?php

declare(strict_types=1);

namespace App\Domain\Activities\Models;

use App\Domain\Shared\Concerns\HasGeo;
use App\Domain\Shared\Models\ContentModel;
use Illuminate\Database\Eloquent\Builder;

class Activity extends ContentModel
{
    use HasGeo;

    protected $guarded = ['id'];

    public array $translatable = [
        'title', 'short_description', 'description', 'best_time_to_visit',
        'included', 'excluded', 'meeting_point', 'cancellation_policy',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'opening_hours' => 'array',
            'price_from' => 'decimal:2',
            'price_to' => 'decimal:2',
            'rating' => 'float',
            'price_checked_at' => 'date',
            'verified_at' => 'date',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_family_friendly' => 'boolean',
            'is_romantic' => 'boolean',
            'is_luxury' => 'boolean',
            'is_free' => 'boolean',
        ];
    }

    public function contentType(): string
    {
        return 'activity';
    }

    public function url(): string
    {
        return route('activities.show', $this->slug);
    }

    public function defaultSchemaType(): string
    {
        return 'TouristAttraction';
    }

    /**
     * Audience filters behind /things-to-do/{families|couples|budget|luxury|free}.
     *
     * "Budget" is derived from price rather than a flag so it cannot drift out of sync
     * with what the item actually costs.
     */
    public function scopeForAudience(Builder $query, string $audience): Builder
    {
        return match ($audience) {
            'families' => $query->where('is_family_friendly', true),
            'couples' => $query->where('is_romantic', true),
            'luxury' => $query->where('is_luxury', true),
            'free' => $query->where('is_free', true),
            'budget' => $query->where(fn (Builder $q) => $q->where('is_free', true)->orWhere('price_from', '<=', 25)),
            default => $query,
        };
    }

    public function durationLabel(): ?string
    {
        if (! $this->duration_minutes) {
            return null;
        }

        $hours = intdiv($this->duration_minutes, 60);
        $minutes = $this->duration_minutes % 60;

        return match (true) {
            $hours === 0 => "{$minutes} min",
            $minutes === 0 => $hours.' '.str('hour')->plural($hours),
            default => "{$hours}h {$minutes}m",
        };
    }
}
