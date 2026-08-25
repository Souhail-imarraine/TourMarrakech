<?php

declare(strict_types=1);

namespace App\Filament\Resources\Activities\Tables;

use App\Filament\Support\ContentTableSchema;
use Filament\Tables\Table;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return ContentTableSchema::configure($table);
    }
}
