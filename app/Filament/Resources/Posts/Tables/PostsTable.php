<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Tables;

use App\Filament\Support\ContentTableSchema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        // Posts have no location column, so the shared schema is built without it and the
        // blog-specific columns are pushed in afterwards.
        return ContentTableSchema::configure($table, withLocation: false)
            ->pushColumns([
                TextColumn::make('category.slug')->label('Category')->badge()->toggleable(),
                TextColumn::make('author.name')->label('Author')->toggleable()->placeholder('—'),
                TextColumn::make('reading_minutes')->label('Read')->suffix(' min')->toggleable(),
                IconColumn::make('is_pillar')->label('Pillar')->boolean()->toggleable(),
            ]);
    }
}
