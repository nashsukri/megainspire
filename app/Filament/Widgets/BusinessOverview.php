<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Partners\PartnerResource;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Business Overview: each figure only appears to users allowed to see the underlying records. */
class BusinessOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Business Overview';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): array
    {
        return ['default' => 2, 'lg' => 4];
    }

    protected function getStats(): array
    {
        $stats = [];

        if (InquiryResource::canViewAny()) {
            $inquiries = fn () => InquiryResource::getEloquentQuery();
            $thisMonth = $inquiries()->where('created_at', '>=', now()->startOfMonth())->count();
            $lastMonth = $inquiries()->whereBetween('created_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->startOfMonth()])->count();

            $stats[] = Stat::make('Inquiries this month', $thisMonth)
                ->description($lastMonth.' last month')
                ->icon('heroicon-o-inbox-arrow-down')
                ->url(InquiryResource::getUrl('index', ['tab' => 'all']));
            $stats[] = Stat::make('Open inquiries', $inquiries()->open()->count())
                ->description($inquiries()->where('status', InquiryStatus::New)->count().' new, '.$inquiries()->open()->whereNull('assigned_to')->count().' unassigned')
                ->icon('heroicon-o-funnel')
                ->url(InquiryResource::getUrl('index'));
            $stats[] = Stat::make('Confirmed this year', $inquiries()->where('status', InquiryStatus::Confirmed)->where('closed_at', '>=', now()->startOfYear())->count())
                ->icon('heroicon-o-check-badge')->color('success');
        }

        if (PartnerResource::canViewAny()) {
            $stats[] = Stat::make('Pending partner applications', Partner::whereIn('status', PartnerStatus::pending())->count())
                ->description(trans_choice(':count approved partner|:count approved partners', Partner::where('status', PartnerStatus::Approved)->count()))
                ->icon('heroicon-o-user-group')
                ->url(PartnerResource::getUrl('index'));
        }

        if (EventResource::canViewAny()) {
            $stats[] = Stat::make('Upcoming events', Event::query()->upcoming()->count())
                ->description('Published, not yet ended')
                ->icon('heroicon-o-calendar-days')
                ->url(EventResource::getUrl('index', ['tab' => 'upcoming']));
        }

        return $stats;
    }
}
