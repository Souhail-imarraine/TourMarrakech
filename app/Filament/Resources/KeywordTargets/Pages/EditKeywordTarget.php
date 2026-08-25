<?php

namespace App\Filament\Resources\KeywordTargets\Pages;

use App\Filament\Resources\KeywordTargets\KeywordTargetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKeywordTarget extends EditRecord
{
    protected static string $resource = KeywordTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
