<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Modules\Expenses\Actions\SyncCompanyMembers;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    /** The company and its people are saved together or not at all. */
    protected ?bool $hasDatabaseTransactions = true;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update(Arr::except($data, ['manager_ids', 'member_ids']));
        app(SyncCompanyMembers::class)->handle($record, $data['manager_ids'], $data['member_ids'] ?? [], auth()->user());

        return $record;
    }
}
