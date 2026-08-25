<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PartnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo')->label('')->circular()->height(36),
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),

                TextColumn::make('status')->badge()->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'suspended' => 'danger',
                        default => 'warning',
                    }),

                TextColumn::make('email')->searchable()->toggleable()->placeholder('—'),
                TextColumn::make('listings_count')->counts('listings')->label('Listings'),
                TextColumn::make('users_count')->counts('users')->label('Users')->toggleable(),
                TextColumn::make('commission_percent')->suffix('%')->placeholder('—')->toggleable(),

                IconColumn::make('verified_at')->label('Verified')->boolean(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending', 'active' => 'Active', 'suspended' => 'Suspended',
                ]),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
