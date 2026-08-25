<?php

declare(strict_types=1);

namespace App\Filament\Resources\Events\Tables;

use App\Filament\Support\ContentTableSchema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return ContentTableSchema::configure($table)
            ->pushColumns([
                TextColumn::make('starts_at')->date('j M Y')->sortable(),
                TextColumn::make('venue')->toggleable()->placeholder('—'),
            ]);
    }
}
