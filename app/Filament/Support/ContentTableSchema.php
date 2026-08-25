<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

/** The listing table shared by every content resource. */
final class ContentTableSchema
{
    public static function configure(Table $table, bool $withLocation = true): Table
    {
        $columns = [
            ImageColumn::make('featured_image')->label('')->square()->height(40),

            TextColumn::make('title')
                ->searchable()
                ->sortable()
                ->limit(48)
                ->weight('medium')
                ->description(fn ($record): string => '/'.$record->slug),

            TextColumn::make('status')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'published' => 'success',
                    'review' => 'warning',
                    'archived' => 'danger',
                    default => 'gray',
                })
                ->sortable(),
        ];

        if ($withLocation) {
            $columns[] = TextColumn::make('location.name')
                ->label('Area')
                ->toggleable()
                ->placeholder('—');
        }

        $columns[] = IconColumn::make('is_featured')->label('Featured')->boolean()->sortable();

        // Surfaces pages with no SEO record at all — the "missing metadata" report of §39.
        $columns[] = IconColumn::make('seo_exists')
            ->label('SEO')
            ->state(fn ($record): bool => $record->seo()->exists())
            ->boolean()
            ->trueIcon('heroicon-o-check-circle')
            ->falseIcon('heroicon-o-exclamation-triangle')
            ->falseColor('warning')
            ->tooltip('Whether this page has custom SEO metadata. Defaults are used when it does not.');

        $columns[] = TextColumn::make('published_at')->dateTime('j M Y')->sortable()->toggleable();

        return $table
            ->columns($columns)
            ->defaultSort('published_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'review' => 'In review',
                    'published' => 'Published',
                    'archived' => 'Archived',
                ]),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
