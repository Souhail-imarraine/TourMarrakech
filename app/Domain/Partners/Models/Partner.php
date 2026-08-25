<?php

declare(strict_types=1);

namespace App\Domain\Partners\Models;

use App\Domain\Bookings\Models\Lead;
use App\Domain\Shared\Concerns\Auditable;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A tourism business supplying listings (master prompt §16).
 */
class Partner extends Model
{
    use Auditable;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['internal_notes'];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'verified_at' => 'datetime',
            'commission_percent' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $partner): void {
            $partner->slug = $partner->slug ?: Str::slug($partner->name);
        });
    }

    /** The people who can sign in on this partner's behalf. */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function listings(): HasMany
    {
        return $this->hasMany(PartnerListing::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /** Only a human decision makes a partner verified — never a signup flow. */
    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /**
     * Enquiries about anything this partner supplies.
     *
     * Resolved through the listings table rather than a direct foreign key, because a
     * lead belongs to the content it was sent about, not to the partner behind it.
     */
    public function leads(): Collection
    {
        $listings = $this->listings()->get(['listable_type', 'listable_id']);

        if ($listings->isEmpty()) {
            return collect();
        }

        return Lead::query()
            ->where(function (Builder $query) use ($listings): void {
                foreach ($listings as $listing) {
                    $query->orWhere(fn (Builder $q) => $q
                        ->where('leadable_type', $listing->listable_type)
                        ->where('leadable_id', $listing->listable_id));
                }
            })
            ->latest()
            ->get();
    }
}
