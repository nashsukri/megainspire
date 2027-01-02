<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Support\Ledgers;
use App\Modules\Expenses\Support\PaymentChoices;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditExpense extends EditRecord
{
    protected static string $resource = ExpenseResource::class;

    public static bool $formActionsAreSticky = true;

    public function getTitle(): string
    {
        return 'Edit expense';
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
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
        return app(SaveExpense::class)->handle($data, auth()->user(), $record);
    }

    protected function getRedirectUrl(): string
    {
        return ExpenseResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
