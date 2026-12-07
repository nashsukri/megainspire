<?php

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Resources\Partners\PartnerResource;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPartners extends ListRecords
{
    protected static string $resource = PartnerResource::class;

    /** Tabs cover "Partner Applications", "Approved Partners" and "Partner Status" from the brief. */
    public function getTabs(): array
    {
        $counts = Partner::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $tabs = [
            'pending' => Tab::make('Awaiting review')
                ->badge((int) $counts->only(array_map(fn ($s) => $s->value, PartnerStatus::pending()))->sum() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', PartnerStatus::pending())),
        ];

        foreach ([PartnerStatus::Approved, PartnerStatus::Rejected, PartnerStatus::Suspended] as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge($counts[$status->value] ?? null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs + ['all' => Tab::make('All')];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
