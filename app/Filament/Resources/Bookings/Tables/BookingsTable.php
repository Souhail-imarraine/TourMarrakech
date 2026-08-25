<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->searchable()->copyable()->weight('medium'),

                TextColumn::make('status')->badge()->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed', 'completed' => 'success',
                        'cancelled', 'refunded' => 'danger',
                        default => 'warning',
                    }),

                TextColumn::make('customer_name')->searchable(),
                TextColumn::make('travel_date')->date('j M Y')->sortable()->placeholder('—'),
                TextColumn::make('people')->toggleable(),

                TextColumn::make('amount_minor')
                    ->label('Total')
                    ->formatStateUsing(fn (?int $state, $record): string => $state === null
                        ? '—'
                        : number_format($state / 100, 2).' '.$record->currency)
                    ->toggleable(),

                TextColumn::make('payment_status')->badge()->toggleable(),
                TextColumn::make('created_at')->since()->sortable()->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled',
                    'completed' => 'Completed', 'refunded' => 'Refunded',
                ]),
                SelectFilter::make('payment_status')->options([
                    'unpaid' => 'Unpaid', 'deposit_paid' => 'Deposit paid', 'paid' => 'Paid', 'refunded' => 'Refunded',
                ]),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
