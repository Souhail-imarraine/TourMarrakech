<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

use App\Domain\Catalog\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasGeo
{
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Orders results by great-circle distance from a point and annotates each row with
     * `distance_km`.
     *
     * The bounding-box WHERE clause is what makes this usable: it lets MariaDB cut the
     * candidate set down using the (latitude, longitude) index before the trigonometry
     * runs, since the haversine expression itself is not sargable. One degree of
     * latitude is ~111km, and the longitude span is widened by 1/cos(lat) so the box
     * stays correct away from the equator.
     */
    public function scopeNearby(Builder $query, float $lat, float $lng, float $radiusKm = 5.0): Builder
    {
        $latDelta = $radiusKm / 111.0;
        $lngDelta = $radiusKm / (111.0 * max(cos(deg2rad($lat)), 0.01));

        return $query
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('longitude', [$lng - $lngDelta, $lng + $lngDelta])
            ->selectRaw(
                '*, (6371 * acos(least(1, cos(radians(?)) * cos(radians(latitude))'
                .' * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))) AS distance_km',
                [$lat, $lng, $lat]
            )
            ->having('distance_km', '<=', $radiusKm)
            ->orderBy('distance_km');
    }
}
