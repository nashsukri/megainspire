<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Modules\Expenses\Actions\SyncCompanyMembers;
use App\Modules\Expenses\Models\Company;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    /** The company and its people are saved together or not at all. */
    protected ?bool $hasDatabaseTransactions = true;

    protected function handleRecordCreation(array $data): Model
    {
        $company = Company::query()->create(Arr::except($data, ['manager_ids', 'member_ids']));
        app(SyncCompanyMembers::class)->handle($company, $data['manager_ids'], $data['member_ids'] ?? [], auth()->user());

        return $company;
    }

    protected function getRedirectUrl(): string
    {
        return CompanyResource::getUrl('index');
    }
}
