<?php

declare(strict_types=1);

namespace App\Filament\Resources\Itineraries\Schemas;

use App\Domain\Activities\Models\Activity;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Places\Models\Place;
use App\Domain\Tours\Models\Tour;
use App\Filament\Support\ContentFormSchema as Shared;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ItineraryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Shared::identity(),
            Shared::media(),

            Section::make('Plan')
                ->schema([
                    TextInput::make('days')->numeric()->required()->default(1)->minValue(1)->maxValue(21),

                    Select::make('audience')->options([
                        'general' => 'General', 'families' => 'Families', 'couples' => 'Couples',
                        'budget' => 'Budget', 'luxury' => 'Luxury', 'first_time' => 'First-time visitors',
                    ])->default('general')->required(),

                    Select::make('pace')->options([
                        'relaxed' => 'Relaxed', 'balanced' => 'Balanced', 'packed' => 'Packed',
                    ])->default('balanced')->required(),

                    Textarea::make('excerpt')
                        ->rows(2)
                        ->maxLength(400)
                        ->helperText('Shown on cards and used as the fallback meta description.')
                        ->columnSpanFull(),
                ])
                ->columns(3),

            Section::make('Days and stops')
                ->description('Totals for time and cost are calculated from these stops — do not enter them by hand.')
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->schema([
                            TextInput::make('day')->numeric()->required()->default(1)->minValue(1),
                            TimePicker::make('start_time')->seconds(false),

                            // Linking to real content is what keeps the itinerary's prices
                            // and durations in step with the pages it points at.
                            MorphToSelect::make('itemable')
                                ->label('Links to')
                                ->types([
                                    MorphToSelect\Type::make(Place::class)->titleAttribute('slug')->label('Place'),
                                    MorphToSelect\Type::make(Activity::class)->titleAttribute('slug')->label('Activity'),
                                    MorphToSelect\Type::make(Tour::class)->titleAttribute('slug')->label('Tour'),
                                    MorphToSelect\Type::make(Restaurant::class)->titleAttribute('slug')->label('Restaurant'),
                                ])
                                ->searchable()
                                ->columnSpanFull(),

                            TextInput::make('title')
                                ->maxLength(180)
                                ->helperText('Only needed for steps with no page behind them, e.g. "walk back through the souks".')
                                ->columnSpanFull(),

                            Textarea::make('notes')->rows(2)->columnSpanFull(),

                            TextInput::make('duration_minutes')
                                ->numeric()
                                ->suffix('minutes')
                                ->helperText('Leave blank to use the linked page’s own suggested duration.'),

                            TextInput::make('cost_override')
                                ->numeric()
                                ->prefix('€')
                                ->helperText('Leave blank to use the linked page’s own price.'),
                        ])
                        ->columns(2)
                        ->orderColumn('position')
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => isset($state['day'])
                            ? 'Day '.$state['day'].(filled($state['title'] ?? null) ? ' — '.$state['title'] : '')
                            : null),
                ]),

            Shared::provenance(),
            Shared::publishing(),
            Shared::seo(),
        ]);
    }
}
