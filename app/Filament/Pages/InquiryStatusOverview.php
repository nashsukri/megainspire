<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Widgets\InquiryPipelineStats;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** "Inquiry Status": the sales pipeline at a glance, scoped to inquiries the user may see. */
class InquiryStatusOverview extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Management';

    protected static ?string $navigationLabel = 'Inquiry Status';

    protected static ?string $title = 'Inquiry Status';

    protected static ?string $slug = 'inquiry-status';

    protected static ?int $navigationSort = 50;

    public static function canAccess(): bool
    {
        return InquiryResource::canViewAny();
    }

    protected function getHeaderWidgets(): array
    {
        return [InquiryPipelineStats::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
