<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Shared\Models\AuditLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * The recent-activity feed of master prompt §15, backed by the audit log (§23).
 *
 * Read-only by design: an audit trail that can be edited from the dashboard is not an
 * audit trail.
 */
class RecentActivity extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent changes')
            ->description('Every create, update and delete, with who made it.')
            ->query(AuditLog::query()->with('user')->latest()->limit(25))
            ->paginated(false)
            ->columns([
                TextColumn::make('created_at')->since()->label('When')->sortable(),

                TextColumn::make('user_name')->label('Who')->placeholder('System'),

                TextColumn::make('event')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'deleted' => 'danger',
                        default => 'info',
                    }),

                TextColumn::make('auditable_type')->label('Type')->badge(),
                TextColumn::make('auditable_id')->label('#'),

                TextColumn::make('changes')
                    ->label('Fields changed')
                    ->state(fn (AuditLog $record): string => implode(', ', $record->changedFields()) ?: '—')
                    ->limit(60)
                    ->wrap(),
            ])
            ->emptyStateHeading('No changes recorded yet');
    }
}
