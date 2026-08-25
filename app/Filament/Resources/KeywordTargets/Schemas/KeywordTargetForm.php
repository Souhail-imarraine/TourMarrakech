<?php

declare(strict_types=1);

namespace App\Filament\Resources\KeywordTargets\Schemas;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Itineraries\Models\Itinerary;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Domain\Tours\Models\Tour;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KeywordTargetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Keyword')
                ->schema([
                    TextInput::make('keyword')
                        ->required()
                        ->maxLength(180)
                        // Stored lowercase so "Things To Do" and "things to do" are one row.
                        ->dehydrateStateUsing(fn (string $state): string => mb_strtolower(trim($state))),

                    Select::make('country')
                        ->options(['us' => 'United States', 'uk' => 'United Kingdom', 'ma' => 'Morocco',
                            'fr' => 'France', 'es' => 'Spain', 'ca' => 'Canada', 'ie' => 'Ireland'])
                        ->default('us')
                        ->required()
                        ->helperText('Volume differs sharply by market, so each is tracked separately.'),

                    TextInput::make('search_volume')->numeric()->minValue(0)->suffix('/mo'),

                    TextInput::make('difficulty')
                        ->numeric()->minValue(0)->maxValue(100)->suffix('%')
                        ->helperText('0-100 from your research tool. Under 30 is realistically winnable for a new site.'),

                    TextInput::make('cpc')->numeric()->prefix('$')->step('0.01'),

                    Select::make('intent')->options([
                        'informational' => 'Informational',
                        'commercial' => 'Commercial',
                        'transactional' => 'Transactional',
                        'navigational' => 'Navigational',
                    ]),
                ])
                ->columns(3),

            Section::make('Page')
                ->description('Which page is meant to win this. Leaving it empty marks the keyword as a content gap.')
                ->schema([
                    MorphToSelect::make('targetable')
                        ->label('Target page')
                        ->types([
                            MorphToSelect\Type::make(Post::class)->titleAttribute('slug')->label('Article'),
                            MorphToSelect\Type::make(Activity::class)->titleAttribute('slug')->label('Activity'),
                            MorphToSelect\Type::make(Place::class)->titleAttribute('slug')->label('Place'),
                            MorphToSelect\Type::make(Tour::class)->titleAttribute('slug')->label('Tour'),
                            MorphToSelect\Type::make(Accommodation::class)->titleAttribute('slug')->label('Stay'),
                            MorphToSelect\Type::make(Itinerary::class)->titleAttribute('slug')->label('Itinerary'),
                        ])
                        ->searchable()
                        ->columnSpanFull(),

                    Select::make('route_name')
                        ->label('…or a listing page')
                        ->options([
                            'home' => '/  (home)',
                            'activities.index' => '/things-to-do',
                            'places.index' => '/places',
                            'tours.index' => '/tours',
                            'tours.dayTrips' => '/day-trips',
                            'restaurants.index' => '/restaurants',
                            'riads.index' => '/riads',
                            'hotels.index' => '/hotels',
                            'itineraries.index' => '/itineraries',
                            'guide.index' => '/travel-guide',
                            'blog.index' => '/blog',
                            'events.index' => '/events',
                        ])
                        ->searchable()
                        ->helperText('For keywords whose page is a listing rather than a single record.')
                        ->columnSpanFull(),

                    Toggle::make('is_primary')
                        ->label('Primary keyword for that page')
                        ->helperText('Writes it into the page’s SEO focus keyword. Only one per page — '
                            .'promoting another demotes this one.'),

                    Select::make('status')
                        ->options([
                            'researching' => 'Researching',
                            'targeting' => 'Targeting',
                            'ranking' => 'Ranking',
                            'won' => 'Won',
                            'dropped' => 'Dropped',
                        ])
                        ->default('researching')
                        ->required(),
                ])
                ->columns(2),

            Section::make('Tracking')
                ->schema([
                    TextInput::make('position')
                        ->numeric()->minValue(1)->maxValue(100)
                        ->helperText('Recorded by hand until Search Console is connected.'),
                    DateTimePicker::make('position_checked_at')->label('Position checked'),
                    TextInput::make('source')->maxLength(60)->placeholder('SEMrush, Ahrefs, Search Console…'),
                    Textarea::make('notes')->rows(3)->columnSpanFull(),
                ])
                ->columns(3)
                ->collapsed(),
        ]);
    }
}
