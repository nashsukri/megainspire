<?php

namespace App\Filament\Resources\MediaPosts\Pages;

use App\Filament\Resources\MediaPosts\MediaPostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMediaPosts extends ListRecords
{
    protected static string $resource = MediaPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
