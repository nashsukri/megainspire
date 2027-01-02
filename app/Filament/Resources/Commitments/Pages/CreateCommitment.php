<?php

namespace App\Filament\Resources\Commitments\Pages;

use App\Filament\Resources\Commitments\CommitmentResource;
use App\Modules\Expenses\Actions\SaveCommitment;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Support\Ledgers;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;

class CreateCommitment extends CreateRecord
{
    protected static string $resource = CommitmentResource::class;

    protected static ?string $title = 'Add monthly commitment';

    public static bool $formActionsAreSticky = true;

    /** Preselected "personal" or company ID, from the tab the user came from. */
    #[Url]
    public string $ledger = '';

    protected function afterFill(): void
    {
        $choices = Ledgers::options(auth()->user(), CompanyRole::Manager);
        $this->data['ledger'] = array_key_exists($this->ledger, $choices) ? $this->ledger : null;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(SaveCommitment::class)->handle($data, auth()->user());
    }

    /** "Save and add another" keeps the company, for entering all its bills in a row. */
    protected function preserveFormDataWhenCreatingAnother(array $data): array
    {
        return array_intersect_key($data, ['ledger' => true]);
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()->label('Save'),
            $this->getCreateAnotherFormAction()->label('Save & add another'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return CommitmentResource::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Commitment saved';
    }
}
