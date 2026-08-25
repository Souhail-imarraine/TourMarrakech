<?php

declare(strict_types=1);

namespace App\Filament\Resources\Places\Schemas;

use App\Filament\Support\ContentFormSchema as Shared;
use App\Filament\Support\LocationOptions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlaceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Shared::identity(),
            Shared::media(),

            Section::make('Visitor information')
                ->schema([
                    Select::make('place_type')->options([
                        'palace' => 'Palace', 'garden' => 'Garden', 'museum' => 'Museum',
                        'mosque' => 'Mosque', 'madrasa' => 'Madrasa', 'square' => 'Square',
                        'souk' => 'Souk', 'quarter' => 'Quarter', 'monument' => 'Monument',
                        'viewpoint' => 'Viewpoint', 'other' => 'Other',
                    ])->required(),

                    TextInput::make('suggested_duration_minutes')->numeric()->suffix('minutes'),

                    TextInput::make('admission_price')->numeric()->minValue(0),
                    Select::make('admission_currency')
                        ->options(['MAD' => 'MAD', 'EUR' => 'EUR'])->default('MAD'),
                    DatePicker::make('price_checked_at')
                        ->label('Admission price last verified')
                        ->helperText('Leave blank unless you checked it yourself.'),

                    Toggle::make('is_free'),
                    Toggle::make('is_family_friendly'),

                    // Free-form so seasonal and Ramadan hours can be recorded honestly.
                    KeyValue::make('opening_hours')
                        ->keyLabel('Day or period')
                        ->valueLabel('Hours')
                        ->columnSpanFull(),

                    Textarea::make('history')->rows(6)->columnSpanFull(),
                    Textarea::make('visitor_tips')->rows(5)->columnSpanFull(),
                    Textarea::make('accessibility')->rows(3)->columnSpanFull(),
                ])
                ->columns(2),

            Shared::geo(LocationOptions::all()),
            Shared::provenance(),
            Shared::publishing(),
            Shared::seo(),
        ]);
    }
}
