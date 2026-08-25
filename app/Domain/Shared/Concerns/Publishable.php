<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Publication state shared by every content type.
 *
 * "Published" deliberately requires a published_at in the past as well as the status,
 * so scheduling a post for next week never leaks it early — including into sitemaps,
 * search results and related-content blocks, which all go through scopePublished().
 */
trait Publishable
{
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->isPast();
    }
}
