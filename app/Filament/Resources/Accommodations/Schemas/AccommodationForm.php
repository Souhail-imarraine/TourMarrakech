<?php

declare(strict_types=1);

namespace App\Filament\Resources\Accommodations\Schemas;

use App\Filament\Support\ContentFormSchema as Shared;
use App\Filament\Support\LocationOptions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AccommodationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Shared::identity(),
            Shared::media(),

            Section::make('Property details')
                ->schema([
                    // `kind` decides which public URL space this appears in: /riads or /hotels.
                    Select::make('kind')->options([
                        'riad' => 'Riad', 'hotel' => 'Hotel', 'guesthouse' => 'Guesthouse',
                        'villa' => 'Villa', 'apartment' => 'Apartment',
                    ])->required()->default('riad')
                        ->helperText('Riads live under /riads; everything else under /hotels.'),

                    TextInput::make('star_rating')->numeric()->minValue(1)->maxValue(5),
                    TextInput::make('room_count')->numeric()->minValue(1),

                    TextInput::make('price_per_night_from')->numeric()->prefix('from')->minValue(0),
                    Select::make('currency')->options(['EUR' => 'EUR', 'USD' => 'USD', 'MAD' => 'MAD'])->default('EUR'),
                    DatePicker::make('price_checked_at')->label('Rate last verified'),

                    TimePicker::make('check_in_from'),
                    TimePicker::make('check_out_until'),

                    TextInput::make('booking_url')->url()->maxLength(255)->columnSpanFull(),
                    TagsInput::make('amenities')->columnSpanFull(),

                    Toggle::make('has_pool'),
                    Toggle::make('has_spa'),
                    Toggle::make('has_restaurant'),
                    Toggle::make('has_rooftop'),
                    Toggle::make('is_family_friendly'),
                    Toggle::make('is_luxury'),
                ])
                ->columns(2),

            Shared::geo(LocationOptions::all()),
            Shared::provenance(),
            Shared::publishing(),
            Shared::seo(),
        ]);
    }
}
