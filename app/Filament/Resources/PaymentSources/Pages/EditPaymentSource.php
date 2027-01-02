<?php

namespace App\Filament\Resources\PaymentSources\Pages;

use App\Filament\Resources\PaymentSources\PaymentSourceResource;
use App\Filament\Support\FormErrors;
use App\Modules\Expenses\Actions\SavePaymentSource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPaymentSource extends EditRecord
{
    protected static string $resource = PaymentSourceResource::class;

    public function getTitle(): string
    {
        return 'Edit '.$this->getRecord()->label();
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return FormErrors::under('data', fn () => app(SavePaymentSource::class)->handle($data, auth()->user(), $record));
    }

    protected function getRedirectUrl(): string
    {
        return PaymentSourceResource::getUrl('index');
    }
}
