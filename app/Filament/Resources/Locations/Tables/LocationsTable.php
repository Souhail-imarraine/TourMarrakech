<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locations\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->color('gray')->toggleable(),
                TextColumn::make('type')->badge()->sortable(),
                TextColumn::make('distance_km')->label('km from centre')->placeholder('—')->toggleable(),
                IconColumn::make('is_active')->boolean(),
                IconColumn::make('show_in_nav')->label('In nav')->boolean()->toggleable(),
                TextColumn::make('position')->sortable(),
            ])
            ->defaultSort('position')
            ->filters([
                SelectFilter::make('type')->options([
                    'city' => 'City', 'neighbourhood' => 'Neighbourhood',
                    'region' => 'Region', 'destination' => 'Destination',
                ]),
            ])
            ->recordActions([EditAction::make()]);
    }
}
