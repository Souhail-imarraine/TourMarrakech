<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locations\Schemas;

use App\Domain\Catalog\Models\Location;
use App\Filament\Support\ContentFormSchema as Shared;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Location')
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('slug')->maxLength(140)->unique(ignoreRecord: true),

                    Select::make('type')->options([
                        'city' => 'City', 'neighbourhood' => 'Neighbourhood',
                        'region' => 'Region', 'destination' => 'Day-trip destination',
                    ])->required()->default('neighbourhood'),

                    Select::make('parent_id')
                        ->label('Part of')
                        ->options(fn (?Location $record): array => Location::query()
                            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                            ->pluck('slug', 'id')
                            ->all())
                        ->searchable()
                        ->placeholder('None'),

                    TextInput::make('latitude')->numeric()->step('0.0000001'),
                    TextInput::make('longitude')->numeric()->step('0.0000001'),
                    TextInput::make('zoom')->numeric()->default(14)->minValue(1)->maxValue(20),
                    TextInput::make('distance_km')->label('Distance from Marrakech (km)')->numeric(),

                    Textarea::make('short_description')->rows(2)->maxLength(400)->columnSpanFull(),

                    Textarea::make('description')
                        ->rows(14)
                        ->helperText('A neighbourhood page only gets indexed when it says something '
                            .'genuinely useful. Pages with no content here return 404 rather than becoming thin pages.')
                        ->columnSpanFull(),

                    FileUpload::make('featured_image')->image()->directory('locations'),

                    TextInput::make('position')->numeric()->default(0),
                    Toggle::make('is_active')->default(true),
                    Toggle::make('show_in_nav')->label('Show in navigation'),
                ])
                ->columns(2),

            Shared::seo(),
        ]);
    }
}
