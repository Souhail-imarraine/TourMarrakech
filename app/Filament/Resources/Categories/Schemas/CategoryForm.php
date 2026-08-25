<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Schemas;

use App\Domain\Catalog\Models\Category;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Category')
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('slug')->maxLength(140)->unique(ignoreRecord: true)
                        ->helperText('Generated from the name if left blank.'),

                    Select::make('type')
                        ->options([
                            'activity' => 'Activity', 'place' => 'Place', 'tour' => 'Tour',
                            'restaurant' => 'Restaurant', 'accommodation' => 'Accommodation',
                            'event' => 'Event', 'blog' => 'Blog',
                        ])
                        ->required()
                        ->default('activity')
                        ->helperText('Scopes this branch so it only appears where it belongs.'),

                    Select::make('parent_id')
                        ->label('Parent category')
                        ->options(fn (?Category $record): array => Category::query()
                            // A category cannot be its own parent.
                            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                            ->pluck('slug', 'id')
                            ->all())
                        ->searchable()
                        ->placeholder('Top level'),

                    Textarea::make('short_description')->rows(2)->maxLength(400)->columnSpanFull(),

                    ColorPicker::make('accent_colour')->helperText('Used by the homepage category strip.'),
                    TextInput::make('position')->numeric()->default(0),

                    Toggle::make('is_active')->default(true),
                    Toggle::make('show_in_nav')->label('Show in navigation'),
                ])
                ->columns(2),
        ]);
    }
}
