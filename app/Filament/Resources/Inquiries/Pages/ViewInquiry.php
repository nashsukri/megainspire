<?php

namespace App\Filament\Resources\Inquiries\Pages;

use App\Filament\Resources\Inquiries\InquiryActions;
use App\Filament\Resources\Inquiries\InquiryResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInquiry extends ViewRecord
{
    protected static string $resource = InquiryResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->reference_no;
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();

        return ($record->company_name ?: $record->full_name).' · '.$record->status->getLabel();
    }

    protected function getHeaderActions(): array
    {
        $refresh = fn () => $this->getRecord()->refresh();

        return [
            InquiryActions::logActivity()->after($refresh),
            InquiryActions::changeStatus()->after($refresh),
            InquiryActions::assign()->after($refresh),
            ActionGroup::make([DeleteAction::make(), RestoreAction::make()]),
        ];
    }
}
