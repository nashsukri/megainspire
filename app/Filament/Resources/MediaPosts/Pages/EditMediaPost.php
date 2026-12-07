<?php

namespace App\Filament\Resources\MediaPosts\Pages;

use App\Filament\Resources\MediaPosts\MediaPostResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditMediaPost extends EditRecord
{
    protected static string $resource = MediaPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
