<?php

declare(strict_types=1);

namespace App\Filament\Partner\Resources\PartnerLeadResource\Pages;

use App\Filament\Partner\Resources\PartnerLeadResource;
use Filament\Resources\Pages\ListRecords;

class ListPartnerLeads extends ListRecords
{
    protected static string $resource = PartnerLeadResource::class;
}
