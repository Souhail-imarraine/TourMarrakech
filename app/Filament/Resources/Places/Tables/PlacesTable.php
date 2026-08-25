<?php

declare(strict_types=1);

namespace App\Filament\Resources\Places\Tables;

use App\Filament\Support\ContentTableSchema;
use Filament\Tables\Table;

class PlacesTable
{
    public static function configure(Table $table): Table
    {
        return ContentTableSchema::configure($table);
    }
}
