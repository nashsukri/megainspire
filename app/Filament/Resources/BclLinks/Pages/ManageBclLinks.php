<?php

namespace App\Filament\Resources\BclLinks\Pages;

use App\Filament\Resources\BclLinks\BclLinkResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Tables\Table;

class ManageBclLinks extends ManageRecords
{
    protected static string $resource = BclLinkResource::class;

    public function getSubheading(): ?string
    {
        return 'External links to BCL.my for registration, tickets, payment, participant access and certificates. Site-wide links are in Settings → BCL Configuration.';
    }

    protected function getHeaderActions(): array
    {
        return [BclLinkResource::createAction()];
    }

    public function table(Table $table): Table
    {
        return parent::table($table)->recordActions(BclLinkResource::rowActions());
    }
}
