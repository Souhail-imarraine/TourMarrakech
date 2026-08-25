<?php

namespace App\Filament\Resources\KeywordTargets;

use App\Domain\Seo\Models\KeywordTarget;
use App\Filament\Resources\KeywordTargets\Pages\CreateKeywordTarget;
use App\Filament\Resources\KeywordTargets\Pages\EditKeywordTarget;
use App\Filament\Resources\KeywordTargets\Pages\ListKeywordTargets;
use App\Filament\Resources\KeywordTargets\Schemas\KeywordTargetForm;
use App\Filament\Resources\KeywordTargets\Tables\KeywordTargetsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class KeywordTargetResource extends Resource
{
    protected static ?string $model = KeywordTarget::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'Keywords';

    protected static ?int $navigationSort = 0;

    protected static ?string $recordTitleAttribute = 'keyword';

    public static function form(Schema $schema): Schema
    {
        return KeywordTargetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KeywordTargetsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKeywordTargets::route('/'),
            'create' => CreateKeywordTarget::route('/create'),
            'edit' => EditKeywordTarget::route('/{record}/edit'),
        ];
    }
}
