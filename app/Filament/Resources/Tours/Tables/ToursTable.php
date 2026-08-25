<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours\Tables;

use App\Filament\Support\ContentTableSchema;
use Filament\Tables\Table;

class ToursTable
{
    public static function configure(Table $table): Table
    {
        return ContentTableSchema::configure($table);
    }
}
