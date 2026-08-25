<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->badge()
                    ->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'warning',
                        'converted' => 'success',
                        'spam', 'closed' => 'gray',
                        default => 'info',
                    }),

                TextColumn::make('name')->searchable()->weight('medium'),

                TextColumn::make('subject')
                    ->label('About')
                    ->state(fn ($record): string => $record->subjectLabel())
                    ->limit(34),

                TextColumn::make('email')->searchable()->toggleable()->placeholder('—'),
                TextColumn::make('phone')->searchable()->toggleable()->placeholder('—'),
                TextColumn::make('preferred_date')->date('j M Y')->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('people')->toggleable()->placeholder('—'),
                TextColumn::make('channel')->badge()->toggleable(),
                TextColumn::make('created_at')->since()->sortable()->label('Received'),
            ])
            // Newest first: an unanswered enquiry loses value by the hour.
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted',
                    'converted' => 'Converted', 'closed' => 'Closed', 'spam' => 'Spam',
                ]),
                SelectFilter::make('channel')->options([
                    'form' => 'Website form', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'phone' => 'Phone',
                ]),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
