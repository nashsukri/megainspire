<?php

namespace App\Filament\Support;

use App\Filament\Pages\Settings\SettingsPage;
use App\Filament\Resources\CmsPages\CmsPageResource;
use App\Filament\Resources\Commitments\CommitmentResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\InquiryActivities\InquiryActivityResource;
use App\Filament\Resources\MediaPosts\MediaPostResource;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\PortfolioProjects\PortfolioProjectResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\IconSize;
use Filament\Support\Icons\Heroicon;

/**
 * What the bottom bar, the "+" sheet and the home screen offer. Every entry is asked of its
 * resource first, so people only see what their role lets them open.
 */
final class PhoneMenu
{
    /**
     * The two lists beside "+": the first two of these that the user may open.
     *
     * @return list<array{label: string, icon: Heroicon, url: string, badge: ?string, active: bool}>
     */
    public static function tabs(): array
    {
        $tabs = [
            [InquiryResource::class, 'Inquiries', Heroicon::OutlinedInboxArrowDown, [InquiryResource::class]],
            [ExpenseResource::class, 'Expenses', Heroicon::OutlinedBanknotes, [ExpenseResource::class, CommitmentResource::class]],
            [PartnerResource::class, 'Partners', Heroicon::OutlinedUserGroup, [PartnerResource::class]],
            [EventResource::class, 'Events', Heroicon::OutlinedCalendarDays, [EventResource::class]],
            [CmsPageResource::class, 'Pages', Heroicon::OutlinedDocumentText, [CmsPageResource::class]],
        ];

        return collect($tabs)
            ->filter(fn (array $tab) => $tab[0]::canViewAny())
            ->take(2)
            ->map(fn (array $tab) => [
                'label' => $tab[1],
                'icon' => $tab[2],
                'url' => $tab[0]::getUrl('index'),
                'badge' => $tab[0]::getNavigationBadge(),
                'active' => collect($tab[3])->contains(fn (string $resource) => request()->routeIs($resource::getRouteBaseName().'.*')),
            ])
            ->values()->all();
    }

    /** @return list<array{label: string, icon: Heroicon, url: string}> */
    public static function quickActions(): array
    {
        $actions = [
            [ExpenseResource::canCreate(...), 'Add expense', Heroicon::OutlinedReceiptPercent, fn () => ExpenseResource::getUrl('create')],
            [CommitmentResource::canViewAny(...), 'Pay a bill', Heroicon::OutlinedCalendarDateRange, fn () => CommitmentResource::getUrl('index')],
            [CustomerResource::canCreate(...), 'New customer', Heroicon::OutlinedUserPlus, fn () => CustomerResource::getUrl('create')],
            [EventResource::canCreate(...), 'New event', Heroicon::OutlinedCalendarDays, fn () => EventResource::getUrl('create')],
            [PortfolioProjectResource::canCreate(...), 'New project', Heroicon::OutlinedPhoto, fn () => PortfolioProjectResource::getUrl('create')],
            [MediaPostResource::canCreate(...), 'New post', Heroicon::OutlinedNewspaper, fn () => MediaPostResource::getUrl('create')],
        ];

        return collect($actions)
            ->filter(fn (array $action) => $action[0]())
            ->map(fn (array $action) => ['label' => $action[1], 'icon' => $action[2], 'url' => $action[3]()])
            ->values()->all();
    }

    /**
     * Work waiting for the user, counted the same way as the numbers in the side menu.
     *
     * @return list<array{label: string, icon: Heroicon, url: string, count: string}>
     */
    public static function waiting(): array
    {
        $lists = [
            [CommitmentResource::class, 'Bills overdue or due soon', Heroicon::OutlinedCalendarDateRange, []],
            [InquiryResource::class, 'New inquiries', Heroicon::OutlinedInboxArrowDown, ['tab' => 'new']],
            [InquiryActivityResource::class, 'Follow-ups overdue', Heroicon::OutlinedClock, []],
            [ContactMessageResource::class, 'New contact messages', Heroicon::OutlinedEnvelope, []],
            [PartnerResource::class, 'Partner applications to review', Heroicon::OutlinedUserGroup, []],
        ];

        return collect($lists)
            ->filter(fn (array $list) => $list[0]::canViewAny())
            ->map(fn (array $list) => [
                'label' => $list[1], 'icon' => $list[2], 'url' => $list[0]::getUrl('index', $list[3]), 'count' => $list[0]::getNavigationBadge(),
            ])
            ->filter(fn (array $list) => $list['count'] !== null)
            ->values()->all();
    }

    /**
     * Forms keep the bottom of the screen for their Save button.
     *
     * @param  array<class-string>  $scopes  the page being shown, as Filament passes it to render hooks
     */
    /** @return array<string, string> menu group => its icon as a CSS image (Filament allows icons on groups or items, not both) */
    public static function groupIcons(): array
    {
        return array_map(
            fn (Heroicon $icon) => 'url("data:image/svg+xml;base64,'.base64_encode(svg($icon->getIconForSize(IconSize::Large))->toHtml()).'")',
            [
                'Dashboard' => Heroicon::OutlinedHome,
                'Website Management' => Heroicon::OutlinedGlobeAlt,
                'Customer Management' => Heroicon::OutlinedUsers,
                'Partner Management' => Heroicon::OutlinedBriefcase,
                'Event Management' => Heroicon::OutlinedCalendarDays,
                'Expenses' => Heroicon::OutlinedWallet,
                'Settings' => Heroicon::OutlinedCog6Tooth,
            ],
        );
    }

    public static function isShownOn(array $scopes): bool
    {
        return auth()->check() && ! collect($scopes)->contains(fn (string $scope) => is_subclass_of($scope, CreateRecord::class)
            || is_subclass_of($scope, EditRecord::class)
            || is_subclass_of($scope, SettingsPage::class));
    }
}
