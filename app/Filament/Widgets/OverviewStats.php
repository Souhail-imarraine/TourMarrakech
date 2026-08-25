<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\Lead;
use App\Domain\Itineraries\Models\Itinerary;
use App\Domain\Places\Models\Place;
use App\Domain\Seo\Models\SeoMetadata;
use App\Domain\Shared\Models\Review;
use App\Domain\Tours\Models\Tour;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

/**
 * The dashboard overview of master prompt §15.
 *
 * Deliberately excludes visitor traffic: that lives in GA4, and duplicating it here would
 * mean a second, worse number that disagrees with the first. These are counts the
 * application is the authority on — content, enquiries and the moderation queue.
 */
class OverviewStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $stats = Cache::remember('admin:overview-stats', 300, fn (): array => [
            'published' => Activity::query()->published()->count()
                + Place::query()->published()->count()
                + Tour::query()->published()->count()
                + Post::query()->published()->count()
                + Itinerary::query()->published()->count(),
            'drafts' => Activity::query()->where('status', 'draft')->count()
                + Place::query()->where('status', 'draft')->count()
                + Post::query()->where('status', 'draft')->count(),
            'newLeads' => Lead::query()->where('status', 'new')->count(),
            'openLeads' => Lead::query()->open()->count(),
            'leadsThisWeek' => Lead::query()->where('created_at', '>=', now()->subWeek())->count(),
            'bookings' => Booking::query()->whereIn('status', ['pending', 'confirmed'])->count(),
            'pendingReviews' => Review::query()->where('is_verified', false)->count(),
            'missingSeo' => $this->missingSeoCount(),
        ]);

        return [
            Stat::make('Published pages', $stats['published'])
                ->description($stats['drafts'].' still in draft')
                ->color('success'),

            Stat::make('New enquiries', $stats['newLeads'])
                ->description($stats['leadsThisWeek'].' in the last 7 days')
                // Unanswered enquiries are the one number worth alarming on.
                ->color($stats['newLeads'] > 0 ? 'warning' : 'gray'),

            Stat::make('Open bookings', $stats['bookings'])
                ->description($stats['openLeads'].' enquiries still open')
                ->color('info'),

            Stat::make('Awaiting moderation', $stats['pendingReviews'])
                ->description('Unverified reviews — these do not affect ratings')
                ->color($stats['pendingReviews'] > 0 ? 'warning' : 'gray'),

            Stat::make('Pages without SEO data', $stats['missingSeo'])
                ->description('Defaults are used; custom metadata usually does better')
                ->color($stats['missingSeo'] > 0 ? 'danger' : 'success'),
        ];
    }

    /**
     * Published content with no SeoMetadata row — the "missing metadata" report of §39.
     *
     * Counted with one query per type against the polymorphic table rather than loading
     * records, so this stays cheap as the site grows.
     */
    private function missingSeoCount(): int
    {
        $total = 0;

        foreach (['activity' => Activity::class, 'place' => Place::class, 'tour' => Tour::class,
            'post' => Post::class, 'itinerary' => Itinerary::class] as $morph => $class) {
            $withSeo = SeoMetadata::query()->where('seoable_type', $morph)->pluck('seoable_id');

            $total += $class::query()->published()->whereKeyNot($withSeo->all())->count();
        }

        return $total;
    }
}
