<?php

declare(strict_types=1);

namespace App\Domain\Partners\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Links a partner to a piece of content they supply.
 *
 * Polymorphic so ownership works for activities, tours, riads and anything added later
 * without a column on each table.
 */
class PartnerListing extends Model
{
    protected $guarded = ['id'];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function listable(): MorphTo
    {
        return $this->morphTo();
    }
}
