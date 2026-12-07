<?php

namespace App\Filament\Resources\Inquiries;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Inquiries\Pages\ListInquiries;
use App\Filament\Resources\Inquiries\Pages\ViewInquiry;
use App\Filament\Resources\Inquiries\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Inquiries\RelationManagers\StatusHistoryRelationManager;
use App\Filament\Resources\Inquiries\Schemas\InquiryInfolist;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\Inquiry;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Customer inquiries. Every query is scoped with Inquiry::scopeVisibleTo(), so staff who may
 * only see assigned inquiries never load other records (lists, search, URLs, badges).
 */
class InquiryResource extends BaseResource
{
    protected static ?string $model = Inquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Management';

    protected static ?string $navigationLabel = 'All Inquiries';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'reference_no';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        return $user ? $query->visibleTo($user) : $query->whereRaw('1 = 0');
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return static::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', InquiryStatus::New)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'New inquiries';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['reference_no', 'full_name', 'company_name', 'email'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Client' => $record->company_name ?: $record->full_name, 'Status' => $record->status->getLabel()];
    }

    public static function infolist(Schema $schema): Schema
    {
        return InquiryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference_no')->label('Reference')->searchable()->sortable()->weight('medium'),
                TextColumn::make('full_name')->label('Client')->searchable(['full_name', 'company_name', 'email'])
                    ->description(fn (Inquiry $r) => $r->company_name),
                TextColumn::make('division.short_name')->label('Division')->placeholder('—')
                    ->description(fn (Inquiry $r) => $r->service?->name),
                IconColumn::make('includes_digital_solutions')->label('Digital')->boolean()->toggleable(),
                TextColumn::make('proposed_date')->label('Event date')->date('j M Y')->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
                TextColumn::make('created_at')->label('Received')->since()->sortable()
                    ->tooltip(fn (Inquiry $r) => $r->created_at->timezone(config('app.timezone'))->format('j M Y, g:i a')),
            ])
            ->filters([
                SelectFilter::make('status')->options(InquiryStatus::class)->multiple(),
                SelectFilter::make('business_division_id')->label('Division')->relationship('division', 'name'),
                SelectFilter::make('assigned_to')->label('Assigned to')->relationship('assignee', 'name')
                    ->visible(fn () => auth()->user()->can('inquiries.view_any')),
                TrashedFilter::make()->visible(fn () => auth()->user()->can('inquiries.delete')),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    InquiryActions::assign(),
                    InquiryActions::changeStatus(),
                    InquiryActions::logActivity(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class, StatusHistoryRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInquiries::route('/'),
            'view' => ViewInquiry::route('/{record}'),
        ];
    }
}
