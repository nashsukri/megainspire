<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Modules\Crm\Enums\ContactMessageStatus;
use Filament\Resources\Pages\ViewRecord;

class ViewContactMessage extends ViewRecord
{
    protected static string $resource = ContactMessageResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->getRecord()->status === ContactMessageStatus::New && auth()->user()->can('update', $this->getRecord())) {
            $this->getRecord()->update(['status' => ContactMessageStatus::Read]);
        }
    }

    protected function getHeaderActions(): array
    {
        return array_map(fn ($a) => $a->after(fn () => $this->getRecord()->refresh()), ContactMessageResource::statusActions());
    }
}
