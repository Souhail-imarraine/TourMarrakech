<?php

declare(strict_types=1);

namespace App\Filament\Resources\Itineraries\Tables;

use App\Filament\Support\ContentTableSchema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ItinerariesTable
{
    public static function configure(Table $table): Table
    {
        // Itineraries have no location; the useful columns are length, pace and the
        // calculated totals.
        return ContentTableSchema::configure($table, withLocation: false)
            ->pushColumns([
                TextColumn::make('days')->suffix(' days')->sortable(),
                TextColumn::make('audience')->badge()->toggleable(),
                TextColumn::make('pace')->badge()->toggleable(),
                TextColumn::make('estimated_cost')->money('EUR')->label('Est. cost')->placeholder('—')->toggleable(),
                TextColumn::make('items_count')->counts('items')->label('Stops')->toggleable(),
            ])
            ->pushFilters([
                SelectFilter::make('audience')->options([
                    'general' => 'General', 'families' => 'Families', 'couples' => 'Couples',
                    'budget' => 'Budget', 'luxury' => 'Luxury', 'first_time' => 'First-time',
                ]),
            ]);
    }
}
