<?php

declare(strict_types=1);

namespace App\Domain\Itineraries\Models;

use App\Domain\Shared\Concerns\FlattensTranslations;
use App\Domain\Shared\Observers\ItineraryItemObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Translatable\HasTranslations;

/**
 * One step in an itinerary's day.
 *
 * Either points at real content — a Place, Activity, Tour or Restaurant, which makes the
 * step an internal link and keeps its price and hours current — or stands alone as a
 * plain instruction.
 */
#[ObservedBy(ItineraryItemObserver::class)]
class ItineraryItem extends Model
{
    use FlattensTranslations;
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'notes'];

    protected function casts(): array
    {
        return [
            'day' => 'integer',
            'position' => 'integer',
            'duration_minutes' => 'integer',
            'cost_override' => 'decimal:2',
        ];
    }

    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class);
    }

    public function itemable(): MorphTo
    {
        return $this->morphTo();
    }

    /** The linked content's title, or the step's own text. */
    public function label(): string
    {
        $own = (string) $this->getTranslation('title', app()->getLocale(), true);

        if ($own !== '') {
            return $own;
        }

        $linked = $this->relationLoaded('itemable') ? $this->itemable : null;

        return $linked?->translatedTitle() ?? 'Step';
    }

    public function url(): ?string
    {
        $linked = $this->relationLoaded('itemable') ? $this->itemable : null;

        return $linked?->url();
    }

    /** Falls back to how long the linked content suggests allowing. */
    public function effectiveDuration(): ?int
    {
        if ($this->duration_minutes !== null) {
            return $this->duration_minutes;
        }

        $linked = $this->relationLoaded('itemable') ? $this->itemable : null;

        return $linked?->suggested_duration_minutes ?? $linked?->duration_minutes;
    }

    /**
     * The cost of this step.
     *
     * An explicit override wins; otherwise the linked content's own price is used, so an
     * itinerary total can never contradict the prices on the pages it links to.
     * Admission is in dirhams and headline prices in euros, so MAD is converted at a
     * deliberately rough, clearly-documented rate rather than pretending to be exact.
     */
    public function effectiveCost(): float
    {
        if ($this->cost_override !== null) {
            return (float) $this->cost_override;
        }

        $linked = $this->relationLoaded('itemable') ? $this->itemable : null;

        if ($linked === null) {
            return 0.0;
        }

        if (($linked->admission_price ?? null) !== null) {
            return ($linked->admission_currency ?? 'MAD') === 'MAD'
                ? round((float) $linked->admission_price / 11, 2)
                : (float) $linked->admission_price;
        }

        return (float) ($linked->price_from ?? 0);
    }
}
