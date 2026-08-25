<?php

declare(strict_types=1);

namespace App\Filament\Resources\Restaurants\Schemas;

use App\Filament\Support\ContentFormSchema as Shared;
use App\Filament\Support\LocationOptions;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RestaurantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Shared::identity(),
            Shared::media(),

            Section::make('Restaurant details')
                ->schema([
                    Select::make('venue_type')->options([
                        'restaurant' => 'Restaurant', 'cafe' => 'Café', 'rooftop' => 'Rooftop',
                        'street_food' => 'Street food', 'bakery' => 'Bakery', 'bar' => 'Bar',
                    ])->required()->default('restaurant'),

                    Select::make('price_range')->options([
                        'budget' => 'Budget (€)', 'moderate' => 'Moderate (€€)',
                        'upscale' => 'Upscale (€€€)', 'fine_dining' => 'Fine dining (€€€€)',
                    ]),

                    TagsInput::make('cuisines')->columnSpanFull(),
                    TagsInput::make('dietary_options')->columnSpanFull(),
                    TagsInput::make('signature_dishes')->columnSpanFull(),

                    TextInput::make('reservation_url')->url()->maxLength(255)->columnSpanFull(),
                    KeyValue::make('opening_hours')->keyLabel('Day')->valueLabel('Hours')->columnSpanFull(),

                    Toggle::make('serves_alcohol'),
                    Toggle::make('has_terrace'),
                    Toggle::make('accepts_reservations'),
                    Toggle::make('is_family_friendly'),
                    Toggle::make('is_romantic'),
                ])
                ->columns(2),

            Shared::geo(LocationOptions::all()),
            Shared::pricing(),
            Shared::provenance(),
            Shared::publishing(),
            Shared::seo(),
        ]);
    }
}
