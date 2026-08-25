<?php

declare(strict_types=1);

namespace App\Domain\Shared\Observers;

use App\Domain\Shared\Models\Review;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps a content item's cached rating in step with its reviews.
 *
 * Only **verified and published** reviews count. That is the same rule
 * SchemaBuilder::aggregateRating() applies, and enforcing it in one place is what
 * guarantees the number a visitor reads and the number in the structured data can never
 * disagree — a mismatch between the two is a manual-action risk, not just a bug.
 *
 * With no qualifying reviews the columns are set back to null rather than zero, so cards
 * hide the rating block entirely instead of advertising "0.0".
 */
class ReviewObserver
{
    public function saved(Review $review): void
    {
        $this->recalculate($review);
    }

    public function deleted(Review $review): void
    {
        $this->recalculate($review);
    }

    public function restored(Review $review): void
    {
        $this->recalculate($review);
    }

    private function recalculate(Review $review): void
    {
        $subject = $review->reviewable;

        if (! $subject instanceof Model) {
            return;
        }

        $qualifying = $subject->allReviews()
            ->where('is_verified', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());

        $count = (clone $qualifying)->count();

        $subject->forceFill([
            'rating' => $count > 0 ? round((float) (clone $qualifying)->avg('rating'), 1) : null,
            'review_count' => $count > 0 ? $count : null,
        ])->saveQuietly();

        // The homepage trust badge aggregates across every type, so it has to go too.
        cache()->forget('trust-badge');
    }
}
