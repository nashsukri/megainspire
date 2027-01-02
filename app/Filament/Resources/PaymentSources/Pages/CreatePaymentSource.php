<?php

namespace App\Filament\Resources\PaymentSources\Pages;

use App\Filament\Resources\PaymentSources\PaymentSourceResource;
use App\Filament\Support\FormErrors;
use App\Modules\Expenses\Actions\SavePaymentSource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePaymentSource extends CreateRecord
{
    protected static string $resource = PaymentSourceResource::class;

    protected static ?string $title = 'Add card or wallet';

    protected function handleRecordCreation(array $data): Model
    {
        return FormErrors::under('data', fn () => app(SavePaymentSource::class)->handle($data, auth()->user()));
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
        return PaymentSourceResource::getUrl('index');
    }
}
