<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Seo\Models\KeywordTarget;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Keyword coverage at a glance (master prompt §10).
 *
 * Answers the two questions that actually drive the content plan: which researched
 * keywords have no page yet, and how much traffic those gaps represent. A keyword sitting
 * in a spreadsheet with nobody writing for it is worth nothing.
 */
class KeywordCoverage extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $total = KeywordTarget::query()->count();

        if ($total === 0) {
            return [
                Stat::make('Keywords tracked', 0)
                    ->description('Paste a research export under SEO → Keywords to begin')
                    ->color('gray'),
            ];
        }

        $gaps = KeywordTarget::query()->unmapped();
        $gapCount = (clone $gaps)->count();

        // SUM() arrives from MySQL as a string, and number_format() rejects one outright.
        // It is also null when every matching row has no volume recorded.
        $gapVolume = (int) (clone $gaps)->sum('search_volume');

        // The actionable list: no page yet, and low enough difficulty to be worth writing.
        $winnableGaps = (clone $gaps)->where('difficulty', '<=', 30)->count();

        $mappedVolume = (int) KeywordTarget::query()->mapped()->sum('search_volume');

        return [
            Stat::make('Keywords tracked', number_format($total))
                ->description(number_format($mappedVolume).'/mo covered by a page')
                ->color('info'),

            Stat::make('Content gaps', number_format($gapCount))
                ->description(number_format($gapVolume).'/mo with no page behind it')
                ->color($gapCount > 0 ? 'warning' : 'success'),

            Stat::make('Winnable gaps', number_format($winnableGaps))
                ->description('Difficulty 30 or under — write these first')
                ->color($winnableGaps > 0 ? 'danger' : 'gray'),
        ];
    }
}
