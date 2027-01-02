<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Resources\CmsPages\CmsPageResource;
use App\Filament\Resources\CmsPages\Pages\EditCmsPage;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Inquiries\Pages\ListInquiries;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Support\InitialsAvatarProvider;
use App\Filament\Support\PhoneMenu;
use App\Http\Middleware\LogOutWhenIdle;
use App\Http\Middleware\RequireTwoStepLogin;
use App\Modules\Cms\Models\CmsPage;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\BasePage;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * InspireONE — Mega Inspire's business management panel at /admin.
 * Access is restricted by User::canAccessPanel() and every resource is guarded by a policy.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('InspireONE')
            ->login(Login::class)
            ->passwordReset()
            ->profile(isSimple: false)
            // Two-step login: everyone may use it, RequireTwoStepLogin makes it compulsory for Super Admins.
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()], isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireTwoStepLogin::class)
            ->brandLogo(asset('images/brand/inspireone.svg'))
            ->darkModeBrandLogo(asset('images/brand/inspireone-reverse.svg'))
            ->brandLogoHeight('2.5rem')
            // Brand Identity Guideline v1.0: Mega Pink #FF2B83 on Primary Black; same shades as the website.
            ->font('Montserrat', url: asset('fonts/montserrat/montserrat.css'), provider: LocalFontProvider::class)
            ->colors([
                'primary' => array_map(Color::convertToOklch(...), [
                    50 => '#fff1f6', 100 => '#ffe5f0', 200 => '#ffc4dd', 300 => '#ff7fb3', 400 => '#ff2b83',
                    500 => '#f5157a', 600 => '#e0006f', 700 => '#c8005f', 800 => '#a3004e', 900 => '#6e0035', 950 => '#45001f',
                ]),
                'gray' => Color::Zinc,
            ])
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->favicon(asset('favicon.svg'))
            ->sidebarCollapsibleOnDesktop()
            ->bootUsing(function (): void {
                // Phones: a list shows one card per record instead of a table that scrolls sideways.
                Table::configureUsing(fn (Table $table) => $table->stackedOnMobile());
                // Long forms: Save stays on screen.
                BasePage::stickyFormActions();
            })
            ->databaseNotifications()
            // Every model shown in InspireONE must have a policy; missing ones fail closed.
            ->strictAuthorization()
            ->navigationGroups([
                NavigationGroup::make('Dashboard'),
                NavigationGroup::make('Website Management'),
                NavigationGroup::make('Customer Management'),
                NavigationGroup::make('Partner Management'),
                NavigationGroup::make('Event Management'),
                NavigationGroup::make('Expenses'),
                NavigationGroup::make('Settings')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('Lead Assignment')
                    ->group('Customer Management')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->sort(20)
                    ->url(fn () => InquiryResource::getUrl('index', ['tab' => 'unassigned']))
                    ->isActiveWhen(fn () => request()->routeIs(ListInquiries::getRouteName()) && request()->query('tab') === 'unassigned')
                    ->visible(fn () => (bool) auth()->user()?->can('inquiries.assign')),
                self::tabLink('Approved Partners', 'Partner Management', Heroicon::OutlinedCheckBadge, 20, PartnerResource::class, ListPartners::class, 'approved'),
                self::tabLink('Upcoming Events', 'Event Management', Heroicon::OutlinedCalendar, 20, EventResource::class, ListEvents::class, 'upcoming'),
                NavigationItem::make('Add Expense')
                    ->group('Expenses')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->sort(5)
                    ->url(fn () => ExpenseResource::getUrl('create'))
                    ->isActiveWhen(fn () => request()->routeIs(CreateExpense::getRouteName()))
                    ->visible(fn () => ExpenseResource::canCreate()),
                self::legalPageLink('Privacy Policy', 'privacy-policy', 90),
                self::legalPageLink('Terms & Conditions', 'terms-and-conditions', 95),
                self::tabLink('Past Events', 'Event Management', Heroicon::OutlinedArchiveBox, 30, EventResource::class, ListEvents::class, 'past'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            // Phones: bottom bar, home-screen app and phone layout (resources/views/filament/phone, public/css/inspireone.css).
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.phone.head'))
            ->renderHook(PanelsRenderHook::LAYOUT_END, fn (array $scopes) => PhoneMenu::isShownOn($scopes) ? view('filament.phone.bar') : '')
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.idle-logout'))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_END, fn () => view('filament.phone.menu-groups'))
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            // Persistent: also checked on Livewire requests.
            ->authMiddleware([LogOutWhenIdle::class], isPersistent: true);
    }

    /** Sidebar shortcut to a list tab, shown only to users who can open that list. */
    private static function tabLink(string $label, string $group, Heroicon $icon, int $sort, string $resource, string $page, string $tab): NavigationItem
    {
        return NavigationItem::make($label)
            ->group($group)
            ->icon($icon)
            ->sort($sort)
            ->url(fn () => $resource::getUrl('index', ['tab' => $tab]))
            ->isActiveWhen(fn () => request()->routeIs($page::getRouteName()) && request()->query('tab') === $tab)
            ->visible(fn () => $resource::canViewAny());
    }

    /** Settings shortcuts to the legal pages, which are edited as CMS pages. */
    private static function legalPageLink(string $label, string $slug, int $sort): NavigationItem
    {
        $cached = false;
        $record = null;
        // Resolved lazily (once per request) so the panel can boot before migrations run.
        $page = function () use ($slug, &$cached, &$record): ?CmsPage {
            if (! $cached) {
                $record = CmsPage::query()->where('slug', $slug)->first();
                $cached = true;
            }

            return $record;
        };

        return NavigationItem::make($label)
            ->group('Settings')
            ->icon(Heroicon::OutlinedScale)
            ->sort($sort)
            ->url(fn () => $page() ? CmsPageResource::getUrl('edit', ['record' => $page()]) : CmsPageResource::getUrl('index'))
            ->isActiveWhen(fn () => request()->routeIs(EditCmsPage::getRouteName()) && $page() && (string) request()->route('record') === (string) $page()->id)
            ->visible(fn () => $page() !== null && (bool) auth()->user()?->can('update', $page()));
    }
}
