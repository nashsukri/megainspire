<?php

namespace App\Filament\Resources\Inquiries\RelationManagers;

use App\Filament\Resources\Inquiries\InquiryActions;
use App\Modules\Crm\Actions\LogInquiryActivity;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Models\InquiryActivity;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Follow-up records: calls, emails, meetings, notes and scheduled follow-ups. */
class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Follow-up records';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()->can('view', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('j M Y, g:i a'),
                TextColumn::make('type')->badge()->color('gray'),
                TextColumn::make('subject')->placeholder('—')->description(fn (InquiryActivity $r) => str($r->body)->limit(140))->wrap(),
                TextColumn::make('user.name')->label('By'),
                TextColumn::make('due_at')->label('Due')->dateTime('j M Y, g:i a')->placeholder('—')
                    ->color(fn (InquiryActivity $r) => $r->due_at && ! $r->completed_at && $r->due_at->isPast() ? 'danger' : null),
                TextColumn::make('completed_at')->label('Done')->since()
                    ->placeholder(fn (InquiryActivity $r) => $r->type === ActivityType::FollowUp ? 'Open' : '—'),
            ])
            ->headerActions([
                Action::make('log')->label('Log follow-up')->icon(Heroicon::OutlinedPlus)
                    ->visible(fn () => auth()->user()->can('update', $this->getOwnerRecord()))
                    ->schema(InquiryActions::activityFields())
                    ->action(function (array $data): void {
                        app(LogInquiryActivity::class)->handle($this->getOwnerRecord(), auth()->user(), $data);
                    })
                    ->successNotificationTitle('Follow-up recorded'),
            ])
            ->recordActions([
                Action::make('complete')->label('Mark done')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (InquiryActivity $record) => $record->completed_at === null && auth()->user()->can('update', $record))
                    ->action(fn (InquiryActivity $record) => $record->update(['completed_at' => now()])),
            ]);
    }
}
