<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Double opt-in subscriber (master prompt §31).
 *
 * A row starts as `pending` and is only mailable once confirmed, so an address typed in
 * by someone else never receives mail. consented_at records when the box was ticked.
 */
class NewsletterSubscriber extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['confirmation_token'];

    protected function casts(): array
    {
        return [
            'consented_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $subscriber): void {
            $subscriber->confirmation_token ??= Str::random(64);
            $subscriber->consented_at ??= now();
        });
    }

    public function scopeMailable(Builder $query): Builder
    {
        return $query->where('status', 'confirmed')->whereNotNull('confirmed_at');
    }

    public function confirm(): void
    {
        $this->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
            'confirmation_token' => null,
        ]);
    }
}
