<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Shared\Models\ContentModel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Visitor-submitted reviews.
 *
 * Everything arrives unpublished and unverified, so a submission changes nothing a
 * visitor can see and cannot move a rating. Only an editor marking it verified in the
 * admin does that — which is what keeps the displayed score and the AggregateRating
 * markup trustworthy (master prompt §12).
 */
class ReviewController extends Controller
{
    public function store(Request $request, string $type, string $slug): RedirectResponse
    {
        $class = Relation::getMorphedModel($type);

        abort_unless($class !== null && is_subclass_of($class, ContentModel::class), 404);

        /** @var ContentModel $subject */
        $subject = $class::query()->published()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:120'],
            'author_country' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'min:20', 'max:4000'],
            // Honeypot: bots fill hidden fields, people do not.
            'website' => ['prohibited'],
        ], [
            'body.min' => 'Please write at least a sentence or two so the review is useful to others.',
        ]);

        $subject->allReviews()->create([
            ...collect($validated)->except('website')->all(),
            'source' => 'Website submission',
            'is_verified' => false,
            'published_at' => null,
            'reviewed_at' => now(),
        ]);

        return back()
            ->with('review_status', 'Thank you — your review has been sent for moderation and will appear once checked.')
            ->withFragment('reviews');
    }
}
