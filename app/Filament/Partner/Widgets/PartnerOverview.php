<?php

declare(strict_types=1);

namespace App\Filament\Partner\Widgets;

use App\Domain\Bookings\Models\Lead;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * What a partner actually needs on opening the portal: how many people asked, how many
 * are still waiting for an answer, and how many listings they have live.
 */
class PartnerOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $partner = Auth::user()?->currentPartner();

        if ($partner === null) {
            return [];
        }

        $leads = $partner->leads();
        $new = $leads->where('status', 'new')->count();
        $thisMonth = $leads->filter(fn (Lead $l): bool => $l->created_at?->isCurrentMonth() ?? false)->count();

        return [
            Stat::make('Live listings', $partner->listings()->count())
                ->description($partner->isVerified() ? 'Verified partner' : 'Awaiting verification')
                ->color($partner->isVerified() ? 'success' : 'warning'),

            Stat::make('New enquiries', $new)
                ->description('Waiting for a first reply')
                // The only number worth alarming on: an unanswered enquiry goes cold fast.
                ->color($new > 0 ? 'warning' : 'gray'),

            Stat::make('Enquiries this month', $thisMonth)
                ->description('Total received, all statuses')
                ->color('info'),
        ];
    }
}
