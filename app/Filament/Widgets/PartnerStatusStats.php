<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Partners\PartnerResource;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PartnerStatusStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): array
    {
        return ['default' => 2, 'lg' => 5];
    }

    protected function getStats(): array
    {
        $counts = Partner::query()->toBase()->whereNull('deleted_at')
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $tabs = [
            PartnerStatus::PendingReview->value => 'pending', PartnerStatus::UnderVerification->value => 'pending',
            PartnerStatus::Approved->value => 'approved', PartnerStatus::Rejected->value => 'rejected', PartnerStatus::Suspended->value => 'suspended',
        ];

        return array_map(fn (PartnerStatus $status) => Stat::make($status->getLabel(), (int) ($counts[$status->value] ?? 0))
            ->color($status->getColor())
            ->url(PartnerResource::getUrl('index', ['tab' => $tabs[$status->value]])),
            PartnerStatus::cases());
    }
}
