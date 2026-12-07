<?php

namespace App\Filament\Resources\MediaPosts\Pages;

use App\Filament\Resources\MediaPosts\MediaPostResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMediaPost extends CreateRecord
{
    protected static string $resource = MediaPostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = auth()->id();

        return $data;
    }
}
