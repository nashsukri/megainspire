<?php

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Resources\Partners\PartnerResource;
use App\Modules\Partners\Actions\ChangePartnerStatus;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/** Review screen: application details, documents, history and the decision actions. */
class ViewPartner extends ViewRecord
{
    protected static string $resource = PartnerResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();

        return $record->reference_no.' · '.$record->applicant_type->getLabel().' · '.$record->status->getLabel();
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->statusAction('verify', PartnerStatus::UnderVerification, 'Start verification', Heroicon::OutlinedMagnifyingGlass, 'warning'),
            $this->statusAction('approve', PartnerStatus::Approved, fn (Partner $record) => $record->status === PartnerStatus::Suspended ? 'Reinstate' : 'Approve', Heroicon::OutlinedCheckCircle, 'success'),
            $this->statusAction('reject', PartnerStatus::Rejected, 'Reject', Heroicon::OutlinedXCircle, 'danger'),
            $this->statusAction('suspend', PartnerStatus::Suspended, 'Suspend', Heroicon::OutlinedPauseCircle, 'gray'),
            $this->statusAction('reopen', PartnerStatus::PendingReview, 'Return to review', Heroicon::OutlinedArrowUturnLeft, 'gray'),
            Action::make('listing')
                ->label(fn (Partner $record) => $record->is_publicly_listed ? 'Hide from Partner Network' : 'Show in Partner Network')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('gray')
                ->visible(fn (Partner $record) => $record->status === PartnerStatus::Approved
                    && $record->public_listing_consent && auth()->user()->can('review', $record))
                ->requiresConfirmation()
                ->modalDescription('Only the business name, service categories and coverage areas are shown publicly.')
                ->action(function (Partner $record, ChangePartnerStatus $workflow): void {
                    $this->runSafely(fn () => $workflow->setListing($record, ! $record->is_publicly_listed, auth()->user()), 'Listing updated');
                }),
            ActionGroup::make([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ]),
        ];
    }

    private function statusAction(string $name, PartnerStatus $to, string|\Closure $label, Heroicon $icon, string $color): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (Partner $record) => ! $record->trashed()
                && $record->status->canTransitionTo($to)
                && auth()->user()->can('review', $record))
            ->modalHeading(fn (Partner $record) => (is_string($label) ? $label : $label($record)).': '.$record->name)
            ->schema([
                Textarea::make('remarks')
                    ->label($to->requiresRemarks() ? 'Reason' : 'Remarks')
                    ->helperText('Internal only — recorded in the status history, never emailed to the applicant.')
                    ->required($to->requiresRemarks())
                    ->maxLength(2000),
                Toggle::make('notify_applicant')
                    ->label('Email the applicant about this decision')
                    ->default(true)
                    ->visible(in_array($to, [PartnerStatus::Approved, PartnerStatus::Rejected, PartnerStatus::Suspended], true)),
            ])
            ->action(function (Partner $record, array $data, ChangePartnerStatus $workflow) use ($to): void {
                $this->runSafely(
                    fn () => $workflow->handle($record, $to, auth()->user(), $data['remarks'] ?? null, (bool) ($data['notify_applicant'] ?? false)),
                    'Status changed to '.$to->getLabel(),
                );
            });
    }

    private function runSafely(callable $callback, string $success): void
    {
        try {
            $callback();
            $this->getRecord()->refresh();
            Notification::make()->success()->title($success)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title('Not changed')->body(collect($e->errors())->flatten()->first())->send();
        }
    }
}
