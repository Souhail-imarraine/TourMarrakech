<?php

namespace App\Filament\Resources\KeywordTargets\Pages;

use App\Filament\Resources\KeywordTargets\KeywordTargetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKeywordTargets extends ListRecords
{
    protected static string $resource = KeywordTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
