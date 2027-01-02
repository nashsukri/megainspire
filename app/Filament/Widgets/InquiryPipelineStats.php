<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Modules\Crm\Enums\InquiryStatus;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** One card per inquiry status, linking to the filtered list. */
class InquiryPipelineStats extends StatsOverviewWidget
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
        $counts = InquiryResource::getEloquentQuery()
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return array_map(fn (InquiryStatus $status) => Stat::make($status->getLabel(), (int) ($counts[$status->value] ?? 0))
            ->color($status->getColor())
            ->url(InquiryResource::getUrl('index', ['tab' => 'all', 'filters' => ['status' => ['values' => [$status->value]]]])),
            InquiryStatus::cases());
    }
}
