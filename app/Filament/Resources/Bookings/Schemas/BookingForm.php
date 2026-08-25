<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Booking')
                ->description('Created by staff from a confirmed enquiry. No payment provider is connected yet, so payment fields are recorded manually.')
                ->schema([
                    TextInput::make('reference')
                        ->disabled()
                        ->dehydrated(false)
                        ->helperText('Generated automatically and given to the customer.'),

                    Select::make('status')
                        ->options([
                            'pending' => 'Pending', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled',
                            'completed' => 'Completed', 'refunded' => 'Refunded',
                        ])
                        ->required()
                        ->default('pending'),

                    TextInput::make('customer_name')->required()->maxLength(120),
                    TextInput::make('customer_email')->email()->maxLength(255),
                    TextInput::make('customer_phone')->tel()->maxLength(40),

                    DatePicker::make('travel_date'),
                    TextInput::make('people')->numeric()->default(1)->minValue(1)->maxValue(60),
                ])
                ->columns(2),

            Section::make('Money')
                ->schema([
                    // Stored in minor units; entered in whole currency for sanity.
                    TextInput::make('amount_minor')
                        ->label('Total')
                        ->numeric()
                        ->prefix('cents')
                        ->helperText('In minor units — 12000 means €120.00.'),

                    Select::make('currency')->options(['EUR' => 'EUR', 'USD' => 'USD', 'MAD' => 'MAD'])->default('EUR'),

                    TextInput::make('commission_percent')->numeric()->suffix('%')->minValue(0)->maxValue(100),

                    Select::make('payment_status')
                        ->options([
                            'unpaid' => 'Unpaid', 'deposit_paid' => 'Deposit paid',
                            'paid' => 'Paid', 'refunded' => 'Refunded',
                        ])
                        ->default('unpaid'),

                    TextInput::make('payment_provider')->maxLength(60)->placeholder('Stripe, cash, bank transfer…'),
                    TextInput::make('payment_reference')->maxLength(120),
                    DateTimePicker::make('paid_at'),
                ])
                ->columns(2)
                ->collapsed(),

            Section::make('Notes')
                ->schema([
                    DateTimePicker::make('confirmed_at'),
                    DateTimePicker::make('cancelled_at'),
                    Textarea::make('cancellation_reason')->rows(2)->columnSpanFull(),
                    Textarea::make('notes')->rows(3)->columnSpanFull(),
                ])
                ->columns(2)
                ->collapsed(),
        ]);
    }
}
