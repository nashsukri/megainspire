<?php

namespace App\Filament\Resources\Expenses\Concerns;

use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Support\Ledgers;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/** List tabs: everything, personal, and one per company the user belongs to. */
trait HasLedgerTabs
{
    public function getTabs(): array
    {
        $companies = once(fn () => Company::query()->forMember(auth()->user())->orderBy('name')->pluck('name', 'id'));

        return [
            'all' => Tab::make('All'),
            Ledgers::PERSONAL => Tab::make('Personal')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('company_id')),
        ] + $companies->mapWithKeys(fn (string $name, int $id) => [
            "company-$id" => Tab::make($name)->modifyQueryUsing(fn (Builder $query) => $this->limitToCompany($query, $id)),
        ])->all();
    }

    protected function limitToCompany(Builder $query, int $id): Builder
    {
        return $query->where('company_id', $id);
    }

    /** A new record starts on the tab it was added from. */
    public function addUrl(): string
    {
        $ledger = str_replace('company-', '', (string) $this->activeTab);

        return static::getResource()::getUrl('create', $ledger === 'all' || $ledger === '' ? [] : ['ledger' => $ledger]);
    }
}
