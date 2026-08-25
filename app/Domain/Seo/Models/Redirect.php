<?php

declare(strict_types=1);

namespace App\Domain\Seo\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A managed 301 or 410.
 *
 * 410 rows carry no destination: they tell search engines a URL is intentionally gone,
 * which de-indexes it far faster than letting it 404 (master prompt §12).
 */
class Redirect extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isGone(): bool
    {
        return $this->status_code === 410;
    }
}
