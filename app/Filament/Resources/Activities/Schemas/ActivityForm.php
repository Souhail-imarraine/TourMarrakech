<?php

declare(strict_types=1);

namespace App\Filament\Resources\Activities\Schemas;

use App\Filament\Support\ContentFormSchema as Shared;
use App\Filament\Support\LocationOptions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Shared::identity(),
            Shared::media(),

            Section::make('Activity details')
                ->schema([
                    TextInput::make('duration_minutes')->numeric()->suffix('minutes'),
                    Select::make('difficulty')->options([
                        'easy' => 'Easy',
                        'moderate' => 'Moderate',
                        'challenging' => 'Challenging',
                    ]),
                    TextInput::make('minimum_age')->numeric()->minValue(0),
                    TextInput::make('maximum_capacity')->numeric()->minValue(1),
                    TextInput::make('booking_url')->url()->maxLength(255)->columnSpanFull(),

                    TagsInput::make('included')->helperText('One item per tag.')->columnSpanFull(),
                    TagsInput::make('excluded')->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Audience')
                ->description('Drives the /things-to-do landing pages.')
                ->schema([
                    Toggle::make('is_family_friendly')->label('Good with children'),
                    Toggle::make('is_romantic')->label('Good for couples'),
                    Toggle::make('is_luxury')->label('Luxury'),
                    Toggle::make('is_free')->label('Free'),
                ])
                ->columns(2)
                ->collapsed(),

            Shared::geo(LocationOptions::all()),
            Shared::pricing(),
            Shared::provenance(),
            Shared::publishing(),
            Shared::seo(),
        ]);
    }
}
