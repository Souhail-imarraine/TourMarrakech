<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

use App\Domain\Shared\Models\Faq;
use App\Domain\Shared\Models\Review;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasFaqs
{
    public function faqs(): MorphMany
    {
        return $this->morphMany(Faq::class, 'faqable')->orderBy('position');
    }

    /**
     * Only published, attributed reviews — what the public pages read. Ratings are never
     * synthesised: if this comes back empty the templates hide the rating block entirely
     * rather than showing a placeholder score (master prompt §12).
     */
    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable')
            ->whereNotNull('published_at')
            ->latest('published_at');
    }

    /**
     * Every review including unmoderated ones.
     *
     * Writes and admin listings go through this: creating via the filtered `reviews()`
     * relation would be misleading, since a new submission is by definition not yet
     * published.
     */
    public function allReviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable')->latest();
    }
}
