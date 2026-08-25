<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Business')
                ->schema([
                    TextInput::make('name')->required()->maxLength(160),
                    TextInput::make('slug')->maxLength(180)->unique(ignoreRecord: true)
                        ->helperText('Generated from the name if left blank.'),

                    Select::make('status')
                        ->options(['pending' => 'Pending', 'active' => 'Active', 'suspended' => 'Suspended'])
                        ->default('pending')
                        ->required()
                        ->helperText('Only active partners can have listings shown as theirs.'),

                    FileUpload::make('logo')->image()->directory('partners'),

                    Textarea::make('description')->rows(3)->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Contact')
                ->schema([
                    TextInput::make('contact_name')->maxLength(120),
                    TextInput::make('email')->email()->maxLength(255),
                    TextInput::make('phone')->tel()->maxLength(40),
                    TextInput::make('whatsapp')->tel()->maxLength(40),
                    TextInput::make('website')->url()->maxLength(255),
                    TextInput::make('address')->maxLength(255),
                ])
                ->columns(2),

            Section::make('Access')
                ->description('People who can sign in for this partner.')
                ->schema([
                    Select::make('users')
                        ->relationship('users', 'email')
                        ->multiple()
                        ->preload()
                        ->searchable()
                        ->helperText('Give these accounts the "partner" role as well.'),
                ]),

            Section::make('Commercial')
                ->schema([
                    TextInput::make('commission_percent')->numeric()->suffix('%')->minValue(0)->maxValue(100),
                    Toggle::make('is_featured')->label('Featured partner'),

                    // Verification asserts a real business was checked, so it records who.
                    DateTimePicker::make('verified_at')->label('Verified on'),
                    TextInput::make('verified_by')
                        ->maxLength(120)
                        ->helperText('Who confirmed this is a real, trading business.'),

                    Textarea::make('internal_notes')
                        ->rows(3)
                        ->helperText('Never shown to the partner or the public.')
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->collapsed(),
        ]);
    }
}
