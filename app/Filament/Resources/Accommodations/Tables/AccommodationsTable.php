<?php

declare(strict_types=1);

namespace App\Filament\Resources\Accommodations\Tables;

use App\Filament\Support\ContentTableSchema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AccommodationsTable
{
    public static function configure(Table $table): Table
    {
        // `kind` decides which public URL space a property lives in, so it is worth
        // showing and filtering on directly.
        return ContentTableSchema::configure($table)
            ->pushColumns([
                TextColumn::make('kind')->badge()->sortable(),
            ])
            ->pushFilters([
                SelectFilter::make('kind')->options([
                    'riad' => 'Riad', 'hotel' => 'Hotel', 'guesthouse' => 'Guesthouse',
                    'villa' => 'Villa', 'apartment' => 'Apartment',
                ]),
            ]);
    }
}
