<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')->searchable()->sortable(),
                TextColumn::make('to_path')->placeholder('— (gone)')->searchable(),
                TextColumn::make('status_code')->badge()
                    ->color(fn (int $state): string => $state === 410 ? 'danger' : 'success'),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('hits')->sortable()->label('Hits'),
                TextColumn::make('last_hit_at')->dateTime('j M Y')->placeholder('never')->toggleable(),
            ])
            ->defaultSort('hits', 'desc')
            ->recordActions([EditAction::make()]);
    }
}
