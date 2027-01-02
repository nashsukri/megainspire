<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Modules\Identity\Actions\ResetTwoStepLogin;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetTwoStepLogin')->label('Reset two-step login')->icon(Heroicon::OutlinedDevicePhoneMobile)->color('gray')
                ->visible(fn (User $record) => $record->hasTwoStepLogin() && auth()->user()->can('resetTwoStepLogin', $record))
                ->requiresConfirmation()
                ->modalDescription('For somebody who lost their phone and recovery codes. First make sure that it is really them asking: afterwards the password alone is enough to sign in, until they set it up again.')
                ->action(fn (User $record) => app(ResetTwoStepLogin::class)->handle($record, auth()->user()))
                ->successNotificationTitle('Two-step login is off for this account'),
            DeleteAction::make(), RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return UserResource::protectSelf($this->getRecord())($data);
    }

    protected function afterSave(): void
    {
        UserResource::syncRole($this->getRecord(), $this->form->getRawState()['role'] ?? null);
    }
}
