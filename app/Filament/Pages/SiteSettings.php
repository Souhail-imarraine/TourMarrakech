<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Shared\Models\Setting;
use App\Domain\Shared\Support\Company;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Switches that change how the live site behaves, without a deploy.
 */
class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Site settings';

    protected static string|null|\UnitEnum $navigationGroup = 'Users';

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.site-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            Setting::BOOKINGS_ENABLED => Setting::bookingsEnabled(),
            Company::SETTING_KEY => Company::all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Bookings')
                    ->description('Controls whether travellers can reach the booking and payment flow.')
                    ->schema([
                        Toggle::make(Setting::BOOKINGS_ENABLED)
                            ->label('Accept bookings')
                            ->helperText(
                                'Off: the booking and payment pages return 404, and enquiries collect '.
                                'interest instead. Turn this on once there are partners to fulfil bookings '.
                                'and Stripe keys are set. Existing booking records are never deleted.'
                            ),
                    ]),

                Section::make('Business identity')
                    ->description(
                        'Shown in the footer, on the contact page and in the Organization structured '.
                        'data Google reads. Leave anything you do not have blank — a field left empty '.
                        'is hidden, which is far better than a placeholder that turns out to be false.'
                    )
                    ->schema([
                        TextInput::make(Company::SETTING_KEY.'.legal_name')
                            ->label('Registered business name')
                            ->helperText('Only if different from the brand name.')
                            ->maxLength(160),

                        TextInput::make(Company::SETTING_KEY.'.email')
                            ->label('Public email')
                            ->email()
                            ->maxLength(160),

                        TextInput::make(Company::SETTING_KEY.'.phone')
                            ->label('Public phone')
                            ->tel()
                            ->helperText('International format, e.g. +212 5 24 00 00 00.')
                            ->maxLength(40),

                        TextInput::make(Company::SETTING_KEY.'.registration')
                            ->label('Registration number (RC / ICE)')
                            ->helperText('Optional, and a strong trust signal where you have one.')
                            ->maxLength(80),
                    ])
                    ->columns(2),

                Section::make('Address')
                    ->schema([
                        TextInput::make(Company::SETTING_KEY.'.address_street')->label('Street')->maxLength(160),
                        TextInput::make(Company::SETTING_KEY.'.address_city')->label('City')->maxLength(80),
                        TextInput::make(Company::SETTING_KEY.'.address_postal')->label('Postal code')->maxLength(20),
                        TextInput::make(Company::SETTING_KEY.'.address_country')->label('Country')->maxLength(80),
                        TextInput::make(Company::SETTING_KEY.'.address_country_code')
                            ->label('Country code')
                            ->helperText('Two letters, e.g. MA. Used by structured data.')
                            ->maxLength(2),
                    ])
                    ->columns(2)
                    ->collapsed(),

                Section::make('Social profiles')
                    ->description('Feed schema.org sameAs, which is how Google links this site to your accounts.')
                    ->schema([
                        TextInput::make(Company::SETTING_KEY.'.instagram')->label('Instagram URL')->url()->maxLength(255),
                        TextInput::make(Company::SETTING_KEY.'.facebook')->label('Facebook URL')->url()->maxLength(255),
                        TextInput::make(Company::SETTING_KEY.'.tiktok')->label('TikTok URL')->url()->maxLength(255),
                        TextInput::make(Company::SETTING_KEY.'.youtube')->label('YouTube URL')->url()->maxLength(255),
                        TextInput::make(Company::SETTING_KEY.'.tripadvisor')->label('Tripadvisor URL')->url()->maxLength(255),
                    ])
                    ->columns(2)
                    ->collapsed(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        Setting::put(Setting::BOOKINGS_ENABLED, (bool) $state[Setting::BOOKINGS_ENABLED]);

        // Blank fields are dropped rather than stored as empty strings, so every consumer
        // can treat "absent" as the single meaning of "we do not have this".
        Setting::put(Company::SETTING_KEY, array_filter(
            (array) ($state[Company::SETTING_KEY] ?? []),
            static fn ($v): bool => is_string($v) && trim($v) !== '',
        ));

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }

    public static function canAccess(): bool
    {
        // Editors manage content; switching the commercial flow on is an admin decision.
        return Auth::user()?->hasRole('admin') ?? false;
    }
}
