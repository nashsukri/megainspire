<?php

namespace App\Filament\Resources\Inquiries;

use App\Models\User;
use App\Modules\Crm\Actions\AssignInquiry;
use App\Modules\Crm\Actions\ChangeInquiryStatus;
use App\Modules\Crm\Actions\LogInquiryActivity;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/** Inquiry workflow actions shared by the list (Lead Assignment) and the inquiry screen. */
final class InquiryActions
{
    public static function assign(): Action
    {
        return Action::make('assign')
            ->label(fn (Inquiry $record) => $record->assigned_to ? 'Reassign' : 'Assign')
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('primary')
            ->visible(fn (Inquiry $record) => ! $record->trashed() && auth()->user()->can('assign', $record))
            ->fillForm(fn (Inquiry $record) => ['assigned_to' => $record->assigned_to])
            ->schema([
                Select::make('assigned_to')->label('Assign to')->required()->native(false)->searchable()
                    ->options(fn () => AssignInquiry::eligibleAssignees()->pluck('name', 'id')),
            ])
            ->action(fn (Inquiry $record, array $data) => self::run(
                fn () => app(AssignInquiry::class)->handle($record, User::findOrFail($data['assigned_to']), auth()->user()),
                'Inquiry assigned',
            ));
    }

    public static function changeStatus(): Action
    {
        return Action::make('changeStatus')
            ->label('Change status')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->visible(fn (Inquiry $record) => ! $record->trashed() && auth()->user()->can('update', $record))
            ->schema([
                Select::make('status')->required()->native(false)->live()
                    ->options(fn (Inquiry $record) => collect(InquiryStatus::cases())
                        ->reject(fn (InquiryStatus $s) => $s === $record->status || ($s === InquiryStatus::Assigned && ! $record->assigned_to))
                        ->mapWithKeys(fn (InquiryStatus $s) => [$s->value => $s->getLabel()])),
                Textarea::make('remarks')->maxLength(2000)
                    ->label(fn (Get $get) => in_array($get('status'), ['lost', 'cancelled'], true) ? 'Reason' : 'Remarks')
                    ->required(fn (Get $get) => in_array($get('status'), ['lost', 'cancelled'], true))
                    ->helperText('Internal only. Recorded in the status history.'),
            ])
            ->action(fn (Inquiry $record, array $data) => self::run(
                fn () => app(ChangeInquiryStatus::class)->handle($record, InquiryStatus::from($data['status']), auth()->user(), $data['remarks'] ?? null),
                'Status updated',
            ));
    }

    public static function logActivity(): Action
    {
        return Action::make('logActivity')
            ->label('Log follow-up')
            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
            ->color('gray')
            ->visible(fn (Inquiry $record) => ! $record->trashed() && auth()->user()->can('update', $record))
            ->schema(self::activityFields())
            ->action(fn (Inquiry $record, array $data) => self::run(
                fn () => app(LogInquiryActivity::class)->handle($record, auth()->user(), $data),
                'Follow-up recorded',
            ));
    }

    /** @return list<Field> */
    public static function activityFields(): array
    {
        return [
            Select::make('type')->options(ActivityType::class)->default(ActivityType::Call->value)->required()->native(false)->live(),
            TextInput::make('subject')->maxLength(200),
            Textarea::make('body')->label('Notes')->rows(4)->maxLength(5000),
            DateTimePicker::make('due_at')->label('Follow up on')->seconds(false)->after('now')
                ->required(fn (Get $get) => $get('type') === ActivityType::FollowUp->value || $get('type') === ActivityType::FollowUp)
                ->visible(fn (Get $get) => $get('type') === ActivityType::FollowUp->value || $get('type') === ActivityType::FollowUp),
        ];
    }

    private static function run(callable $callback, string $success): void
    {
        try {
            $callback();
            Notification::make()->success()->title($success)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title('Not saved')->body(collect($e->errors())->flatten()->first())->send();
        }
    }
}
