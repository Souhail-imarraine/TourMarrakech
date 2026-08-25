<?php

declare(strict_types=1);

namespace App\Domain\Itineraries\Models;

use App\Domain\Shared\Models\ContentModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Itinerary extends ContentModel
{
    protected $guarded = ['id'];

    public array $translatable = ['title', 'excerpt', 'short_description', 'description'];

    protected function casts(): array
    {
        return [
            'days' => 'integer',
            'total_minutes' => 'integer',
            'estimated_cost' => 'decimal:2',
            'verified_at' => 'date',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function contentType(): string
    {
        return 'itinerary';
    }

    public function url(): string
    {
        return route('itineraries.show', $this->slug);
    }

    public function defaultSchemaType(): string
    {
        // schema.org models a multi-day plan as a trip made of sub-trips.
        return 'TouristTrip';
    }

    /** Itineraries have no location of their own; they move across the city. */
    public function cardRelations(): array
    {
        return ['categories.parent'];
    }

    public function cardSubtitle(): ?string
    {
        return $this->days.' '.str('day')->plural($this->days);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItineraryItem::class)->orderBy('day')->orderBy('position');
    }

    public function scopeForAudience(Builder $query, string $audience): Builder
    {
        return $query->where('audience', $audience);
    }

    /**
     * Items grouped by day, ready for the day-by-day template.
     *
     * @return Collection<int, Collection<int, ItineraryItem>>
     */
    public function itemsByDay(): Collection
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('itemable')->get();

        return $items->groupBy('day');
    }

    /**
     * Recalculates the cached totals from the items.
     *
     * Cost falls back to whatever the linked content actually charges, so an itinerary's
     * estimate cannot drift away from the prices shown on the pages it links to. Where
     * nothing has a price the total stays null rather than becoming a misleading €0.
     */
    public function recalculateTotals(): void
    {
        $items = $this->items()->with('itemable')->get();

        $minutes = $items->sum(fn (ItineraryItem $item): int => (int) $item->effectiveDuration());
        $cost = $items->sum(fn (ItineraryItem $item): float => (float) $item->effectiveCost());

        $this->forceFill([
            'total_minutes' => $minutes > 0 ? $minutes : null,
            'estimated_cost' => $cost > 0 ? round($cost, 2) : null,
        ])->saveQuietly();
    }

    public function durationLabel(): string
    {
        return $this->days.' '.str('day')->plural($this->days);
    }

    /** Average time per day, which is what tells a reader whether the pace suits them. */
    public function dailyHours(): ?float
    {
        if (! $this->total_minutes || $this->days < 1) {
            return null;
        }

        return round($this->total_minutes / 60 / $this->days, 1);
    }
}
