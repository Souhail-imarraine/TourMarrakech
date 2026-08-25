<?php

declare(strict_types=1);

namespace App\Domain\Events\Models;

use App\Domain\Shared\Concerns\HasGeo;
use App\Domain\Shared\Models\ContentModel;
use Illuminate\Database\Eloquent\Builder;

class Event extends ContentModel
{
    use HasGeo;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'short_description', 'description'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'opening_hours' => 'array',
            'price_from' => 'decimal:2',
            'price_to' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price_checked_at' => 'date',
            'verified_at' => 'date',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_free' => 'boolean',
        ];
    }

    public function contentType(): string
    {
        return 'event';
    }

    public function url(): string
    {
        return route('events.show', $this->slug);
    }

    public function defaultSchemaType(): string
    {
        return 'Event';
    }

    public function cardSubtitle(): ?string
    {
        return $this->starts_at?->format('j M Y');
    }

    /** An event is upcoming until its end date passes, not its start date. */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('ends_at', '>=', now())
                ->orWhere(fn (Builder $inner) => $inner->whereNull('ends_at')->where('starts_at', '>=', now()));
        })->orderBy('starts_at');
    }
}
