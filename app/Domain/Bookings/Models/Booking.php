<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Models;

use App\Domain\Shared\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A commitment with money attached (master prompt §17).
 *
 * No payment provider is wired up yet, so every booking is currently created by staff
 * from an enquiry. The payment, commission and cancellation columns exist so that adding
 * Stripe later is a matter of populating them rather than migrating live reservations.
 *
 * Amounts are stored in minor units (cents) — summing float euros across a commission
 * split is exactly where rounding errors turn into real money.
 */
class Booking extends Model
{
    use Auditable;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'people' => 'integer',
            'amount_minor' => 'integer',
            'deposit_minor' => 'integer',
            'commission_percent' => 'integer',
            'paid_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $booking): void {
            $booking->reference ??= static::generateReference();
        });
    }

    /** Short, unambiguous reference: no O/0 or I/1 confusion when read aloud. */
    public static function generateReference(): string
    {
        do {
            $reference = 'MRK-'.Str::upper(Str::random(6));
            $reference = str_replace(['O', 'I', '0', '1'], ['X', 'Y', 'Z', 'W'], $reference);
        } while (static::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function bookable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'confirmed'])
            ->where(fn (Builder $q) => $q->whereNull('travel_date')->orWhere('travel_date', '>=', today()))
            ->orderBy('travel_date');
    }

    public function amount(): ?float
    {
        return $this->amount_minor === null ? null : $this->amount_minor / 100;
    }

    /** What the platform earns, once a commission rate is agreed with the provider. */
    public function commission(): ?float
    {
        if ($this->amount_minor === null || $this->commission_percent === null) {
            return null;
        }

        return round($this->amount_minor * $this->commission_percent / 100 / 100, 2);
    }
}
