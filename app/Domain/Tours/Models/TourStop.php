<?php

declare(strict_types=1);

namespace App\Domain\Tours\Models;

use App\Domain\Places\Models\Place;
use App\Domain\Shared\Concerns\FlattensTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * One waypoint on a tour itinerary.
 *
 * Linking to a Place is optional: it turns the itinerary into internal links when the
 * stop has a page of its own, and stays plain descriptive text when it does not.
 */
class TourStop extends Model
{
    use FlattensTranslations;
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'description'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'day' => 'integer',
            'position' => 'integer',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }
}
