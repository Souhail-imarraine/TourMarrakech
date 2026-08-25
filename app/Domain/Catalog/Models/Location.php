<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Activities\Models\Activity;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Domain\Seo\Models\SeoMetadata;
use App\Domain\Shared\Concerns\FlattensTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

/**
 * Neighbourhoods and destinations. Backs the /marrakech/{slug} geo-SEO pages of
 * master prompt §42 and gives content a home for "nearby" recommendations.
 */
class Location extends Model
{
    use FlattensTranslations;
    use HasTranslations;
    use SoftDeletes;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'short_description', 'description'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
            'show_in_nav' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $location): void {
            $location->slug = $location->slug ?: Str::slug((string) $location->getTranslation('name', 'en', true));
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function places(): HasMany
    {
        return $this->hasMany(Place::class);
    }

    public function restaurants(): HasMany
    {
        return $this->hasMany(Restaurant::class);
    }

    public function accommodations(): HasMany
    {
        return $this->hasMany(Accommodation::class);
    }

    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMetadata::class, 'seoable');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeNeighbourhoods(Builder $query): Builder
    {
        return $query->where('type', 'neighbourhood');
    }

    public function url(): string
    {
        return route('locations.show', $this->slug);
    }
}
