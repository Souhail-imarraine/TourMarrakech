<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    // Indentation makes the tree readable in a flat table.
                    ->formatStateUsing(fn (string $state, $record): string => str_repeat('— ', $record->depth).$state),

                TextColumn::make('slug')->color('gray')->toggleable(),
                TextColumn::make('type')->badge()->sortable(),
                TextColumn::make('parent.slug')->label('Parent')->placeholder('—')->toggleable(),
                IconColumn::make('is_active')->boolean(),
                IconColumn::make('show_in_nav')->label('In nav')->boolean()->toggleable(),
                TextColumn::make('position')->sortable(),
            ])
            ->defaultSort('type')
            ->filters([
                SelectFilter::make('type')->options([
                    'activity' => 'Activity', 'place' => 'Place', 'tour' => 'Tour',
                    'restaurant' => 'Restaurant', 'accommodation' => 'Accommodation',
                    'event' => 'Event', 'blog' => 'Blog',
                ]),
            ])
            ->recordActions([EditAction::make()]);
    }
}
