<?php

namespace App\Filament\Resources\HomepageSections\Pages;

use App\Filament\Resources\HomepageSections\HomepageSectionResource;
use Filament\Resources\Pages\ListRecords;

class ListHomepageSections extends ListRecords
{
    protected static string $resource = HomepageSectionResource::class;

    public function getSubheading(): ?string
    {
        return 'Drag to reorder. Featured Projects and Upcoming Events only appear when published records exist.';
    }
}
