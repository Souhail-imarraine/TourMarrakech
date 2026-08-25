<?php

declare(strict_types=1);

namespace App\Filament\Resources\KeywordTargets\Tables;

use App\Domain\Seo\Models\KeywordTarget;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KeywordTargetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // The Page column reads the related record for every row; without this it is
            // one query per keyword.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('targetable'))
            ->columns([
                TextColumn::make('keyword')->searchable()->sortable()->weight('medium')->limit(46),

                TextColumn::make('search_volume')
                    ->label('Volume')
                    ->sortable()
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : number_format($state).'/mo'),

                TextColumn::make('difficulty')
                    ->label('KD')
                    ->sortable()
                    ->badge()
                    ->formatStateUsing(fn (?int $state, KeywordTarget $record): string => $state === null
                        ? '—'
                        : $state.'% · '.$record->difficultyLabel())
                    // Colour by whether a young site can realistically win it.
                    ->color(fn (?int $state): string => match (true) {
                        $state === null => 'gray',
                        $state <= 29 => 'success',
                        $state <= 49 => 'warning',
                        default => 'danger',
                    }),

                TextColumn::make('opportunity')
                    ->label('Opportunity')
                    ->state(fn (KeywordTarget $record): string => (string) $record->opportunityScore())
                    ->tooltip('Volume ÷ difficulty. A sorting aid, not a prediction.')
                    ->toggleable(),

                TextColumn::make('page')
                    ->label('Page')
                    ->state(fn (KeywordTarget $record): string => $record->pageLabel())
                    ->url(fn (KeywordTarget $record): ?string => $record->pageUrl())
                    ->openUrlInNewTab()
                    ->color(fn (KeywordTarget $record): string => $record->isMapped() ? 'gray' : 'danger')
                    ->limit(30),

                IconColumn::make('is_primary')->label('Primary')->boolean()->toggleable(),

                TextColumn::make('status')->badge()->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'won', 'ranking' => 'success',
                        'targeting' => 'info',
                        'dropped' => 'gray',
                        default => 'warning',
                    }),

                TextColumn::make('position')->label('Pos')->placeholder('—')->sortable()->toggleable(),
                TextColumn::make('country')->badge()->toggleable(),
            ])
            ->defaultSort('search_volume', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'researching' => 'Researching', 'targeting' => 'Targeting',
                    'ranking' => 'Ranking', 'won' => 'Won', 'dropped' => 'Dropped',
                ]),
                SelectFilter::make('country')->options([
                    'us' => 'US', 'uk' => 'UK', 'ma' => 'Morocco', 'fr' => 'France', 'es' => 'Spain',
                ]),
                Filter::make('unmapped')
                    ->label('Content gaps only')
                    ->query(fn (Builder $query): Builder => $query->unmapped()),
                Filter::make('winnable')
                    ->label('Winnable (KD ≤ 30)')
                    ->query(fn (Builder $query): Builder => $query->where('difficulty', '<=', 30)),
            ])
            ->headerActions([self::importAction()])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('No keywords yet')
            ->emptyStateDescription('Paste an export from your research tool to get started.');
    }

    /**
     * Bulk paste from a research tool.
     *
     * The realistic workflow is copying rows straight out of SEMrush or Ahrefs, so the
     * parser accepts their formatting ("2.9K", "16%") rather than demanding a cleaned CSV.
     * Existing keywords are updated, not duplicated, so re-pasting a refreshed export is
     * safe.
     */
    private static function importAction(): Action
    {
        return Action::make('import')
            ->label('Paste keywords')
            ->icon('heroicon-o-clipboard-document-list')
            ->modalWidth('2xl')
            ->schema([
                Select::make('country')
                    ->options(['us' => 'United States', 'uk' => 'United Kingdom', 'ma' => 'Morocco',
                        'fr' => 'France', 'es' => 'Spain'])
                    ->default('us')
                    ->required()
                    ->helperText('Which market these volumes are for.'),

                Textarea::make('rows')
                    ->label('Keyword, volume, difficulty — one per line')
                    ->rows(14)
                    ->required()
                    ->placeholder("things to do in marrakech\t2.9K\t16\nbest things to do in marrakech\t260\t7")
                    ->helperText('Tab, comma or column-separated. Header rows are ignored. '
                        .'Pasting a keyword that already exists updates it instead of duplicating.'),

                Select::make('source')
                    ->options(['SEMrush' => 'SEMrush', 'Ahrefs' => 'Ahrefs', 'Search Console' => 'Search Console', 'Manual' => 'Manual'])
                    ->default('SEMrush'),
            ])
            ->action(function (array $data): void {
                $rows = KeywordTarget::parseExport($data['rows']);

                if ($rows === []) {
                    Notification::make()
                        ->warning()
                        ->title('Nothing recognised')
                        ->body('No keyword rows were found in that paste.')
                        ->send();

                    return;
                }

                $created = 0;
                $updated = 0;

                foreach ($rows as $row) {
                    $target = KeywordTarget::updateOrCreate(
                        ['keyword' => $row['keyword'], 'country' => $data['country']],
                        array_filter([
                            'search_volume' => $row['search_volume'],
                            'difficulty' => $row['difficulty'],
                            'source' => $data['source'],
                        ], fn ($v) => $v !== null),
                    );

                    $target->wasRecentlyCreated ? $created++ : $updated++;
                }

                Notification::make()
                    ->success()
                    ->title("{$created} added, {$updated} updated")
                    ->body('Unmapped keywords are your content gaps — filter by "Content gaps only".')
                    ->send();
            });
    }
}
