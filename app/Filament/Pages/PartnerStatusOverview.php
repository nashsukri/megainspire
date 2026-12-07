<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Widgets\PartnerStatusStats;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** "Partner Status": partners by review status. */
class PartnerStatusOverview extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static string|UnitEnum|null $navigationGroup = 'Partner Management';

    protected static ?string $navigationLabel = 'Partner Status';

    protected static ?string $title = 'Partner Status';

    protected static ?string $slug = 'partner-status';

    protected static ?int $navigationSort = 50;

    public static function canAccess(): bool
    {
        return PartnerResource::canViewAny();
    }

    protected function getHeaderWidgets(): array
    {
        return [PartnerStatusStats::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
