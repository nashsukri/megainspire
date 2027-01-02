<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Models\Expense;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

    protected static ?string $title = 'Add expense';

    public static bool $formActionsAreSticky = true;

    /** Preselected "personal" or company ID, from the tab the user came from. */
    #[Url]
    public string $ledger = '';

    protected function afterFill(): void
    {
        $this->data['ledger'] = $this->startingLedger();
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(SaveExpense::class)->handle($data, auth()->user());
    }

    /** "Save and add another" keeps the date and where it belongs, for entering a pile of receipts. */
    protected function preserveFormDataWhenCreatingAnother(array $data): array
    {
        return array_intersect_key($data, array_flip(['ledger', 'spent_on', 'payment_method', 'paid_personally']));
    }

    /** Two short buttons fit on one line of a phone. */
    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()->label('Save'),
            $this->getCreateAnotherFormAction()->label('Save & add another'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return ExpenseResource::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Expense saved';
    }

    /** The tab's choice, else the one used last time, else personal. */
    private function startingLedger(): string
    {
        $latest = Expense::query()->where('user_id', auth()->id())->latest('id')->first(['company_id'])?->company_id;
        $ledger = $this->ledger !== '' ? $this->ledger : (string) $latest;

        $usable = ctype_digit($ledger)
            && Company::query()->whereKey((int) $ledger)->where('is_active', true)->forMember(auth()->user())->exists();

        return $usable ? $ledger : SaveExpense::PERSONAL;
    }
}
