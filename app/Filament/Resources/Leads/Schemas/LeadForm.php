<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Enquiry')
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    Select::make('status')
                        ->options([
                            'new' => 'New',
                            'contacted' => 'Contacted',
                            'quoted' => 'Quoted',
                            'converted' => 'Converted',
                            'closed' => 'Closed',
                            'spam' => 'Spam',
                        ])
                        ->required()
                        ->default('new'),

                    TextInput::make('email')->email()->maxLength(255),
                    TextInput::make('phone')->tel()->maxLength(40),

                    DatePicker::make('preferred_date'),
                    TextInput::make('people')->numeric()->minValue(1)->maxValue(60),

                    Select::make('preferred_language')
                        ->options(['en' => 'English', 'fr' => 'Français', 'ar' => 'العربية', 'es' => 'Español'])
                        ->default('en'),

                    Select::make('channel')
                        ->options(['form' => 'Website form', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'phone' => 'Phone'])
                        ->default('form'),

                    // Read-only: this is what the visitor actually wrote, and editing it
                    // would destroy the record of the request being answered.
                    Textarea::make('message')->rows(4)->disabled()->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Follow-up')
                ->schema([
                    DateTimePicker::make('contacted_at')->label('First contacted'),
                    Textarea::make('internal_notes')
                        ->rows(4)
                        ->helperText('Never shown to the customer.')
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Attribution')
                ->schema([
                    TextInput::make('source_url')->disabled(),
                    TextInput::make('utm_source')->disabled(),
                    TextInput::make('utm_medium')->disabled(),
                    TextInput::make('utm_campaign')->disabled(),
                ])
                ->columns(2)
                ->collapsed(),
        ]);
    }
}
