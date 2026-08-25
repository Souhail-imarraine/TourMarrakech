<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Redirect')
                ->description('Applied only when a URL would otherwise 404, so live pages always win.')
                ->schema([
                    TextInput::make('from_path')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->prefix(config('app.url'))
                        ->helperText('Start with a slash, e.g. /old-page'),

                    Select::make('status_code')
                        ->options([
                            301 => '301 — moved permanently',
                            302 => '302 — temporary',
                            410 => '410 — gone (content removed on purpose)',
                        ])
                        ->default(301)
                        ->required()
                        ->live(),

                    TextInput::make('to_path')
                        ->maxLength(255)
                        // A 410 says the content is gone, so it has nowhere to point.
                        ->requiredUnless('status_code', 410)
                        ->visible(fn (callable $get): bool => (int) $get('status_code') !== 410)
                        ->helperText('Destination path or absolute URL.'),

                    Toggle::make('is_active')->default(true),
                ])
                ->columns(2),
        ]);
    }
}
