<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Models;

use App\Domain\Shared\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An enquiry (master prompt §17).
 *
 * Exists independently of any booking: most enquiries never become one, and the ones that
 * do still need their original message kept for context.
 */
class Lead extends Model
{
    use Auditable;
    use SoftDeletes;

    protected $guarded = ['id'];

    /** Never expose the abuse-handling fields through serialisation. */
    protected $hidden = ['ip_address', 'user_agent'];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'people' => 'integer',
            'contacted_at' => 'datetime',
        ];
    }

    public function leadable(): MorphTo
    {
        return $this->morphTo();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', ['new', 'contacted', 'quoted']);
    }

    public function scopeNew(Builder $query): Builder
    {
        return $query->where('status', 'new');
    }

    public function markContacted(): void
    {
        $this->update(['status' => 'contacted', 'contacted_at' => now()]);
    }

    /** What the enquiry was about, for admin listings. */
    public function subjectLabel(): string
    {
        $subject = $this->leadable;

        return $subject !== null && method_exists($subject, 'translatedTitle')
            ? $subject->translatedTitle()
            : 'General enquiry';
    }
}
