<?php

namespace App\Filament\Resources\PartnerDocuments\Pages;

use App\Filament\Resources\PartnerDocuments\PartnerDocumentResource;
use Filament\Resources\Pages\ListRecords;

class ListPartnerDocuments extends ListRecords
{
    protected static string $resource = PartnerDocumentResource::class;

    public function getSubheading(): ?string
    {
        return 'Confidential. Files are stored privately and every download is recorded in the audit log.';
    }
}
