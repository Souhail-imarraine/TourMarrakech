<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

/**
 * Form sections shared by every content resource in the admin.
 *
 * Keeping these in one place is what makes the SEO panel (master prompt §25, §39) and the
 * editorial provenance fields (§27) appear identically on every content type, instead of
 * being re-implemented nine times and drifting apart.
 *
 * Translatable columns are bound by their plain name: spatie/laravel-translatable reads
 * and writes the current locale through the model accessor, so the form needs no special
 * handling until a second locale is enabled.
 */
final class ContentFormSchema
{
    /** Title, slug and the body copy. */
    public static function identity(): Section
    {
        return Section::make('Content')
            ->schema([
                TextInput::make('title')
                    ->required()
                    ->maxLength(180)
                    ->live(onBlur: true)
                    // Only fills an empty slug: changing a published URL breaks links and
                    // loses ranking, so an existing slug is never silently rewritten.
                    ->afterStateUpdated(function (?string $state, callable $get, callable $set): void {
                        if (filled($state) && blank($get('slug'))) {
                            $set('slug', Str::slug($state));
                        }
                    }),

                TextInput::make('slug')
                    ->required()
                    ->maxLength(200)
                    ->unique(ignoreRecord: true)
                    ->helperText('Changing this after publication breaks existing links. Add a redirect if you must.'),

                Textarea::make('short_description')
                    ->rows(3)
                    ->maxLength(400)
                    ->helperText('Shown on cards and used as the fallback meta description.'),

                Textarea::make('description')
                    ->rows(12)
                    ->helperText('HTML is allowed. Use h2 and h3 headings — they become the table of contents.')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function media(): Section
    {
        return Section::make('Image')
            ->schema([
                FileUpload::make('featured_image')
                    ->image()
                    ->directory('content')
                    ->imageEditor()
                    ->maxSize(4096)
                    // MIME types are checked server-side, not just by extension (§23).
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->helperText('Landscape, at least 1200px wide.'),
            ]);
    }

    /** @param array<string, string> $locations */
    public static function geo(array $locations): Section
    {
        return Section::make('Location')
            ->schema([
                Select::make('location_id')
                    ->label('Neighbourhood or area')
                    ->options($locations)
                    ->searchable(),

                TextInput::make('address')->maxLength(255),
                TextInput::make('latitude')->numeric()->step('0.0000001'),
                TextInput::make('longitude')->numeric()->step('0.0000001'),
                TextInput::make('phone')->tel()->maxLength(40),
                TextInput::make('website')->url()->maxLength(255),
            ])
            ->columns(2)
            ->collapsed();
    }

    public static function pricing(): Section
    {
        return Section::make('Pricing')
            ->schema([
                TextInput::make('price_from')->numeric()->prefix('from')->minValue(0),
                TextInput::make('price_to')->numeric()->minValue(0),
                Select::make('currency')
                    ->options(['EUR' => 'EUR', 'USD' => 'USD', 'GBP' => 'GBP', 'MAD' => 'MAD'])
                    ->default('EUR'),
                DatePicker::make('price_checked_at')
                    ->label('Price last verified')
                    ->helperText('Shown to readers. Leave blank if you have not checked it yourself.'),
            ])
            ->columns(2)
            ->collapsed();
    }

    /** Editorial provenance — the trust signals of §27. */
    public static function provenance(): Section
    {
        return Section::make('Verification')
            ->description('Shown on the page so readers know how current the information is.')
            ->schema([
                TextInput::make('reviewed_by')->maxLength(120),
                DatePicker::make('verified_at')->label('Details last verified'),
                TextInput::make('source')->maxLength(160),
                TextInput::make('source_url')->url()->maxLength(255),
            ])
            ->columns(2)
            ->collapsed();
    }

    public static function publishing(): Section
    {
        return Section::make('Publishing')
            ->schema([
                Select::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'review' => 'In review',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ])
                    ->default('draft')
                    ->required(),

                DateTimePicker::make('published_at')
                    ->helperText('A future date schedules the page; it stays out of sitemaps and search until then.'),

                Toggle::make('is_featured')->label('Feature on the homepage'),
            ])
            ->columns(2);
    }

    /**
     * The per-item SEO panel of §25.
     *
     * Bound to the polymorphic seo relation, so leaving it entirely blank is fine —
     * SeoResolver falls back to values derived from the record itself.
     */
    public static function seo(): Section
    {
        return Section::make('SEO')
            ->description('Leave blank to use sensible defaults generated from the content above.')
            ->relationship('seo')
            ->schema([
                TextInput::make('title')
                    ->label('Meta title')
                    ->maxLength(70)
                    ->live(debounce: 400)
                    ->helperText(fn (?string $state): string => $state
                        ? mb_strlen($state).' / 60 characters (Google truncates around 60)'
                        : 'Defaults to the content title.'),

                TextInput::make('focus_keyword')->maxLength(120),

                Textarea::make('description')
                    ->label('Meta description')
                    ->rows(3)
                    ->maxLength(180)
                    ->live(debounce: 400)
                    ->helperText(fn (?string $state): string => $state
                        ? mb_strlen($state).' / 160 characters'
                        : 'Defaults to the short description.')
                    ->columnSpanFull(),

                TextInput::make('canonical_url')
                    ->url()
                    ->maxLength(255)
                    ->helperText('Only set this if this page duplicates another one.')
                    ->columnSpanFull(),

                Toggle::make('allow_indexing')
                    ->default(true)
                    ->helperText('Turning this off removes the page from sitemaps as well.'),

                Toggle::make('allow_following')->default(true),

                TextInput::make('og_title')->label('Social title')->maxLength(120),
                FileUpload::make('og_image')->label('Social image')->image()->directory('og'),
            ])
            ->columns(2)
            ->collapsed();
    }
}
