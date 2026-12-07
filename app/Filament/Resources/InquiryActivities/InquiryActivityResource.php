<?php

namespace App\Filament\Resources\InquiryActivities;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\InquiryActivities\Pages\ListInquiryActivities;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Models\InquiryActivity;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Follow-up Records across all inquiries the user may see. Created from an inquiry. */
class InquiryActivityResource extends BaseResource
{
    protected static ?string $model = InquiryActivity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Management';

    protected static ?string $navigationLabel = 'Follow-up Records';

    protected static ?string $modelLabel = 'follow-up record';

    protected static ?string $slug = 'follow-ups';

    protected static ?int $navigationSort = 40;

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->with(['inquiry', 'user'])
            ->whereHas('inquiry', fn (Builder $q) => $user ? $q->visibleTo($user) : $q->whereRaw('1 = 0'));
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('type', ActivityType::FollowUp)
            ->whereNull('completed_at')->where('due_at', '<', now())->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Overdue follow-ups';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('inquiry.reference_no')->label('Inquiry')->searchable()
                    ->description(fn (InquiryActivity $r) => $r->inquiry?->company_name ?: $r->inquiry?->full_name),
                TextColumn::make('type')->badge()->color('gray'),
                TextColumn::make('subject')->placeholder('—')->searchable()->wrap()
                    ->description(fn (InquiryActivity $r) => str($r->body)->limit(120)),
                TextColumn::make('user.name')->label('By'),
                TextColumn::make('due_at')->label('Due')->dateTime('j M Y, g:i a')->sortable()->placeholder('—')
                    ->color(fn (InquiryActivity $r) => $r->due_at && ! $r->completed_at && $r->due_at->isPast() ? 'danger' : null),
                TextColumn::make('completed_at')->label('Done')->since()->placeholder('Open'),
                TextColumn::make('created_at')->label('Logged')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->options(ActivityType::class),
                SelectFilter::make('user_id')->label('By')->relationship('user', 'name'),
            ])
            ->recordUrl(fn (InquiryActivity $r) => url('/admin/inquiries/'.$r->inquiry_id))
            ->recordActions([
                Action::make('complete')->label('Mark done')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (InquiryActivity $record) => $record->completed_at === null && auth()->user()->can('update', $record))
                    ->action(fn (InquiryActivity $record) => $record->update(['completed_at' => now()])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInquiryActivities::route('/')];
    }
}
