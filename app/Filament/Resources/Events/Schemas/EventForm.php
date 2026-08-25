<?php

declare(strict_types=1);

namespace App\Filament\Resources\Events\Schemas;

use App\Filament\Support\ContentFormSchema as Shared;
use App\Filament\Support\LocationOptions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Shared::identity(),
            Shared::media(),

            Section::make('Event details')
                ->schema([
                    Select::make('event_type')->options([
                        'festival' => 'Festival', 'exhibition' => 'Exhibition', 'concert' => 'Concert',
                        'market' => 'Market', 'sport' => 'Sport', 'cultural' => 'Cultural',
                        'seasonal' => 'Seasonal',
                    ])->required()->default('cultural'),

                    Select::make('recurrence')->options([
                        'annual' => 'Annual', 'monthly' => 'Monthly', 'weekly' => 'Weekly',
                    ])->placeholder('One-off'),

                    DateTimePicker::make('starts_at')->required(),
                    DateTimePicker::make('ends_at')
                        ->after('starts_at')
                        ->helperText('Events stay listed until this date passes.'),

                    TextInput::make('venue')->maxLength(255),
                    TextInput::make('organizer')->maxLength(255),
                    TextInput::make('ticket_url')->url()->maxLength(255)->columnSpanFull(),

                    Toggle::make('is_free'),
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
