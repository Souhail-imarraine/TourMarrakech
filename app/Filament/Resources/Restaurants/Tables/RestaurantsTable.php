<?php

declare(strict_types=1);

namespace App\Filament\Resources\Restaurants\Tables;

use App\Filament\Support\ContentTableSchema;
use Filament\Tables\Table;

class RestaurantsTable
{
    public static function configure(Table $table): Table
    {
        return ContentTableSchema::configure($table);
    }
}
