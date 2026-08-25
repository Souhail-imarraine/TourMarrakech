<?php

declare(strict_types=1);

namespace App\Filament\Partner\Resources;

use App\Domain\Bookings\Models\Lead;
use App\Domain\Partners\Models\PartnerListing;
use App\Filament\Partner\Resources\PartnerLeadResource\Pages\ListPartnerLeads;
use App\Filament\Partner\Resources\PartnerLeadResource\Pages\ViewPartnerLead;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Enquiries about this partner's listings.
 *
 * Read-only: a partner should see and act on their enquiries, but the record of what a
 * customer actually asked belongs to the platform and must not be editable by the
 * business being asked about.
 */
class PartnerLeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $navigationLabel = 'Enquiries';

    protected static ?string $modelLabel = 'enquiry';

    protected static ?int $navigationSort = 1;

    /**
     * Scopes every query to listings owned by the signed-in user's partner.
     *
     * Applied here rather than on each page, so a directly-typed record URL is filtered
     * by the same rule as the listing — the id of another partner's lead simply does not
     * resolve.
     */
    public static function getEloquentQuery(): Builder
    {
        $partner = Auth::user()?->currentPartner();

        if ($partner === null) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        $listings = PartnerListing::query()
            ->where('partner_id', $partner->getKey())
            ->get(['listable_type', 'listable_id']);

        return parent::getEloquentQuery()->where(function (Builder $query) use ($listings): void {
            // No listings means no enquiries, not "all enquiries".
            $query->whereRaw('1 = 0');

            foreach ($listings as $listing) {
                $query->orWhere(fn (Builder $q) => $q
                    ->where('leadable_type', $listing->listable_type)
                    ->where('leadable_id', $listing->listable_id));
            }
        });
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Enquiry')
                ->schema([
                    TextEntry::make('name'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('email')->copyable()->placeholder('—'),
                    TextEntry::make('phone')->copyable()->placeholder('—'),
                    TextEntry::make('preferred_date')->date('j F Y')->placeholder('—'),
                    TextEntry::make('people')->placeholder('—'),
                    TextEntry::make('message')->columnSpanFull()->placeholder('No message'),
                    TextEntry::make('created_at')->dateTime('j F Y, H:i')->label('Received'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')->badge()->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'warning',
                        'converted' => 'success',
                        'spam', 'closed' => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('name')->searchable(),
                TextColumn::make('subject')->label('About')
                    ->state(fn (Lead $record): string => $record->subjectLabel())->limit(34),
                TextColumn::make('email')->toggleable()->placeholder('—'),
                TextColumn::make('preferred_date')->date('j M Y')->placeholder('—')->toggleable(),
                TextColumn::make('people')->toggleable()->placeholder('—'),
                TextColumn::make('created_at')->since()->label('Received')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted',
                    'converted' => 'Converted', 'closed' => 'Closed',
                ]),
            ])
            ->recordActions([ViewAction::make()])
            ->emptyStateHeading('No enquiries yet')
            ->emptyStateDescription('Enquiries about your listings will appear here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartnerLeads::route('/'),
            'view' => ViewPartnerLead::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
