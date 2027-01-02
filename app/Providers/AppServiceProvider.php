<?php

namespace App\Providers;

use App\Http\Controllers\Public\SeoController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Catalogue\Models\Service;
use App\Modules\Catalogue\Models\ServiceCategory;
use App\Modules\Cms\Models\Banner;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\CmsTranslation;
use App\Modules\Cms\Models\HomepageSection;
use App\Modules\Cms\Models\MediaPost;
use App\Modules\Cms\Models\Testimonial;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\ConsentRecord;
use App\Modules\Core\Models\Document;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\ReferenceNumberGenerator;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Crm\Models\ContactMessage;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Crm\Models\InquiryActivity;
use App\Modules\Crm\Models\InquiryStatusHistory;
use App\Modules\Crm\Models\Organisation;
use App\Modules\Events\Models\BclEventMapping;
use App\Modules\Events\Models\Event;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\PaymentSource;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Integrations\Bcl\BclLinkService;
use App\Modules\Integrations\Bcl\Contracts\BclClient;
use App\Modules\Integrations\Bcl\NullBclClient;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use App\Modules\Partners\Models\PartnerDocument;
use App\Modules\Partners\Models\PartnerStatusHistory;
use App\Modules\Portfolio\Models\PortfolioProject;
use App\Policies;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsRepository::class);
        $this->app->singleton(ReferenceNumberGenerator::class);
        $this->app->singleton(BclLinkService::class);

        // Phase 1: no live BCL API. Swap for a real client once official docs & credentials exist.
        $this->app->bind(BclClient::class, NullBclClient::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Everywhere a password is chosen: user form, own profile and "forgot password".
        Password::defaults(fn () => Password::min(12)->letters()->mixedCase()->numbers());

        // Numeric keys only: malformed IDs give 404 instead of a PostgreSQL type error (500).
        // (Filament resources do the same in App\Filament\Resources\BaseResource.)
        Route::pattern('document', '[0-9]+');
        Route::pattern('expense', '[0-9]+');

        // Public navigation lists divisions and services: refresh it whenever they change.
        foreach ([BusinessDivision::class, Service::class, CmsTranslation::class] as $model) {
            $model::saved(fn () => HandleInertiaRequests::flushNavigationCache());
            $model::deleted(fn () => HandleInertiaRequests::flushNavigationCache());
        }

        // sitemap.xml is cached for an hour; rebuild it as soon as listed content changes.
        foreach ([BusinessDivision::class, CmsPage::class, PortfolioProject::class, Event::class, MediaPost::class] as $model) {
            // Block closures: returning false from a model event listener would stop later listeners.
            $model::saved(function (): void {
                Cache::forget(SeoController::CACHE_KEY);
            });
            $model::deleted(function (): void {
                Cache::forget(SeoController::CACHE_KEY);
            });
        }

        Relation::enforceMorphMap([
            'user' => User::class,
            'business_division' => BusinessDivision::class,
            'service_category' => ServiceCategory::class,
            'service' => Service::class,
            'cms_page' => CmsPage::class,
            'homepage_section' => HomepageSection::class,
            'banner' => Banner::class,
            'media_post' => MediaPost::class,
            'testimonial' => Testimonial::class,
            'setting' => Setting::class,
            'organisation' => Organisation::class,
            'customer' => Customer::class,
            'inquiry' => Inquiry::class,
            'contact_message' => ContactMessage::class,
            'partner_category' => PartnerCategory::class,
            'partner' => Partner::class,
            'portfolio_project' => PortfolioProject::class,
            'event' => Event::class,
            'bcl_event_mapping' => BclEventMapping::class,
            'role' => Role::class,
            'document' => Document::class,
            'partner_document' => PartnerDocument::class,
            'consent_record' => ConsentRecord::class,
            'company' => Company::class,
            'expense' => Expense::class,
            'commitment' => Commitment::class,
            'payment_source' => PaymentSource::class,
        ]);

        $this->registerAuthorization();
        $this->registerRateLimiters();
        $this->registerAuthAuditing();
    }

    protected function registerAuthorization(): void
    {
        // Super Admin implicitly holds every *permission* (dotted names such as `partners.review`).
        // Policy abilities (create, forceDelete, ...) are still decided by the policy, so rules that
        // are deliberately `false` for everyone (e.g. creating partners in the admin, deleting
        // yourself) also bind the Super Admin.
        Gate::before(fn (User $user, string $ability) => str_contains($ability, '.')
            && $user->is_active && $user->hasRole(RoleName::SuperAdmin->value) ? true : null);

        $map = [
            CmsPage::class => Policies\CmsPagePolicy::class,
            HomepageSection::class => Policies\ContentPolicy::class,
            Banner::class => Policies\ContentPolicy::class,
            MediaPost::class => Policies\ContentPolicy::class,
            Testimonial::class => Policies\ContentPolicy::class,
            BusinessDivision::class => Policies\CataloguePolicy::class,
            ServiceCategory::class => Policies\CataloguePolicy::class,
            Service::class => Policies\CataloguePolicy::class,
            PortfolioProject::class => Policies\PortfolioPolicy::class,
            Inquiry::class => Policies\InquiryPolicy::class,
            InquiryActivity::class => Policies\InquiryRecordPolicy::class,
            InquiryStatusHistory::class => Policies\InquiryRecordPolicy::class,
            Customer::class => Policies\CustomerPolicy::class,
            Organisation::class => Policies\CustomerPolicy::class,
            ContactMessage::class => Policies\ContactMessagePolicy::class,
            Partner::class => Policies\PartnerPolicy::class,
            PartnerDocument::class => Policies\PartnerRecordPolicy::class,
            PartnerStatusHistory::class => Policies\PartnerRecordPolicy::class,
            PartnerCategory::class => Policies\PartnerCategoryPolicy::class,
            Event::class => Policies\EventPolicy::class,
            BclEventMapping::class => Policies\EventPolicy::class,
            Company::class => Policies\CompanyPolicy::class,
            Commitment::class => Policies\CommitmentPolicy::class,
            PaymentSource::class => Policies\PaymentSourcePolicy::class,
            Expense::class => Policies\ExpensePolicy::class,
            Setting::class => Policies\SettingPolicy::class,
            User::class => Policies\UserPolicy::class,
            Role::class => Policies\RolePolicy::class,
            AuditLog::class => Policies\AuditLogPolicy::class,
        ];

        foreach ($map as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    protected function registerRateLimiters(): void
    {
        RateLimiter::for('public-forms', fn (Request $request) => [
            Limit::perMinute(3)->by('form-min:'.$request->ip()),
            Limit::perHour(10)->by('form-hour:'.$request->ip()),
        ]);

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
    }

    protected function registerAuthAuditing(): void
    {
        EventFacade::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
                AuditLog::record('login', $event->user);
            }
        });

        EventFacade::listen(Failed::class, function (Failed $event): void {
            AuditLog::record('login_failed', null, [], ['email' => $event->credentials['email'] ?? null]);
        });
    }
}
