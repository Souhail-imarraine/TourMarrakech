<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use App\Domain\Shared\Models\Review;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Review moderation, attached to every content resource.
 *
 * Reads the unfiltered `allReviews` relation so unmoderated submissions are visible here —
 * they are invisible everywhere else by design. Marking one verified is what lets it count
 * towards the displayed rating and the AggregateRating markup, so the toggle carries a
 * warning rather than sitting there unexplained.
 */
class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'allReviews';

    protected static ?string $title = 'Reviews';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('author_name')->required()->maxLength(120),
            TextInput::make('author_country')->maxLength(80),

            Select::make('rating')
                ->options([5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star'])
                ->required(),

            TextInput::make('title')->maxLength(160),
            Textarea::make('body')->rows(4)->columnSpanFull(),

            TextInput::make('source')
                ->maxLength(160)
                ->helperText('Where this review came from, e.g. Google, TripAdvisor, or a website submission.'),
            TextInput::make('source_url')->url()->maxLength(255),

            Toggle::make('is_verified')
                ->label('Verified')
                ->helperText('Only verified reviews count towards the displayed rating and the '
                    .'structured data Google reads. Do not tick this unless you have checked it.'),

            DateTimePicker::make('published_at')
                ->label('Published')
                ->helperText('Leave empty to keep this review hidden from the public page.'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('author_name')
            ->columns([
                TextColumn::make('rating')->badge()->sortable()
                    ->color(fn (int $state): string => $state >= 4 ? 'success' : ($state >= 3 ? 'warning' : 'danger')),
                TextColumn::make('author_name')->searchable()->limit(28),
                TextColumn::make('title')->limit(36)->toggleable()->placeholder('—'),
                TextColumn::make('source')->toggleable()->placeholder('—'),
                IconColumn::make('is_verified')->label('Verified')->boolean(),
                IconColumn::make('published_at')->label('Published')->boolean(),
                TextColumn::make('created_at')->dateTime('j M Y')->sortable()->toggleable(),
            ])
            // Unmoderated submissions first — that is the work queue.
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('is_verified')->label('Verified'),
                TernaryFilter::make('published_at')
                    ->label('Published')
                    ->nullable()
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('published_at'),
                        false: fn (Builder $q) => $q->whereNull('published_at'),
                    ),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    /** @return class-string<Review> */
    public static function getModel(): string
    {
        return Review::class;
    }
}
