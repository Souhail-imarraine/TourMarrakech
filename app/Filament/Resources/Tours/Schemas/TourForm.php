<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tours\Schemas;

use App\Filament\Support\ContentFormSchema as Shared;
use App\Filament\Support\LocationOptions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TourForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Shared::identity(),
            Shared::media(),

            Section::make('Tour details')
                ->schema([
                    Select::make('tour_type')->options([
                        'day_trip' => 'Day trip', 'multi_day' => 'Multi-day', 'private' => 'Private',
                        'group' => 'Group', 'guided' => 'Guided', 'self_guided' => 'Self-guided',
                    ])->required()->default('day_trip'),

                    Select::make('transport')->options([
                        'minibus' => 'Minibus', 'car' => 'Car', '4x4' => '4x4', 'coach' => 'Coach',
                        'camel' => 'Camel', 'on_foot' => 'On foot', 'balloon' => 'Balloon',
                    ]),

                    TextInput::make('duration_minutes')->numeric()->suffix('minutes'),
                    TextInput::make('duration_days')->numeric()->default(1)->minValue(1),
                    TextInput::make('departure_point')->maxLength(255),

                    Select::make('destination_location_id')
                        ->label('Destination')
                        ->options(LocationOptions::all())
                        ->searchable(),

                    TextInput::make('group_size_max')->numeric()->minValue(1),
                    TextInput::make('booking_url')->url()->maxLength(255),

                    TagsInput::make('languages')->columnSpanFull(),
                    TagsInput::make('included')->columnSpanFull(),
                    TagsInput::make('excluded')->columnSpanFull(),

                    Toggle::make('has_free_cancellation'),
                    Toggle::make('has_hotel_pickup'),
                    Toggle::make('is_family_friendly'),
                    Toggle::make('is_luxury'),
                ])
                ->columns(2),

            Section::make('Itinerary')
                ->description('Stops appear in order on the tour page. Linking a stop to a place turns it into an internal link.')
                ->schema([
                    Repeater::make('stops')
                        ->relationship()
                        ->schema([
                            TextInput::make('title')->required()->maxLength(180),
                            TextInput::make('duration_minutes')->numeric()->suffix('minutes'),
                            Textarea::make('description')->rows(3)->columnSpanFull(),
                            TextInput::make('day')->numeric()->default(1)->minValue(1),
                        ])
                        ->columns(2)
                        ->orderColumn('position')
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
                ])
                ->collapsed(),

            Shared::geo(LocationOptions::all()),
            Shared::pricing(),
            Shared::provenance(),
            Shared::publishing(),
            Shared::seo(),
        ]);
    }
}
