<?php

namespace App\Filament\Resources\PaymentSources\Pages;

use App\Filament\Resources\PaymentSources\PaymentSourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPaymentSources extends ListRecords
{
    protected static string $resource = PaymentSourceResource::class;

    public function getSubheading(): string
    {
        return 'Your own choices under "Paid with".';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add card or wallet')->icon(Heroicon::OutlinedPlus)];
    }
}
