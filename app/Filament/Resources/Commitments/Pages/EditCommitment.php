<?php

namespace App\Filament\Resources\Commitments\Pages;

use App\Filament\Resources\Commitments\CommitmentResource;
use App\Modules\Expenses\Actions\SaveCommitment;
use App\Modules\Expenses\Support\Ledgers;
use App\Modules\Expenses\Support\PaymentChoices;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCommitment extends EditRecord
{
    protected static string $resource = CommitmentResource::class;

    public static bool $formActionsAreSticky = true;

    public function getTitle(): string
    {
        return 'Edit bill';
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->modalDescription('Past payments stay in your expenses. If the bill has only stopped, enter an end date instead: earlier months stay listed.'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            'ledger' => (string) ($data['company_id'] ?? Ledgers::PERSONAL),
            'payment_method' => PaymentChoices::of($this->getRecord()),
        ] + $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(SaveCommitment::class)->handle($data, auth()->user(), $record);
    }

    protected function getRedirectUrl(): string
    {
        return CommitmentResource::savedUrl($this->getRecord());
    }
}
