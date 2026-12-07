<?php

namespace App\Http\Middleware;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Core\Support\LocaleUrl;
use App\Modules\Events\Enums\BclLinkType;
use App\Modules\Integrations\Bcl\BclLinkService;
use App\Support\PublicPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Props shared with every public page. Only public, non-sensitive settings are exposed —
     * never credentials, internal notes or customer data.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $settings = app(SettingsRepository::class);
        $locale = app()->getLocale();
        $bcl = app(BclLinkService::class);

        return [
            ...parent::share($request),
            'app' => [
                'name' => 'Mega Inspire',
                'locale' => $locale,
                'locales' => config('app.supported_locales'),
                // Prefix for internal links ("" or "/ms") and this page's URL in each language.
                'locale_prefix' => $locale === LocaleUrl::DEFAULT ? '' : '/'.LocaleUrl::PREFIX,
                'alternates' => LocaleUrl::alternates($request),
                'currency' => config('app.currency'),
            ],
            'company' => fn () => [
                'legal_name' => $settings->get('company.legal_name'),
                'brand_name' => $settings->get('company.brand_name'),
                'tagline' => $settings->get('company.tagline'),
                'philosophy' => $settings->get('company.philosophy'),
                'description' => $settings->get('company.description'),
                'registration_no' => $settings->get('company.registration_no'),
            ],
            'contact' => fn () => [
                'email' => $settings->get('contact.email'),
                'phone' => $settings->get('contact.phone'),
                'whatsapp_url' => $this->whatsappUrl($settings),
                'address' => $settings->get('contact.address'),
                'business_hours' => $settings->get('contact.business_hours'),
            ],
            'social' => fn () => array_filter($settings->group('social')),
            // Validated site-wide BCL.my links (participant access, certificates, events listing).
            'bcl' => fn () => array_filter([
                'participant_access' => $bcl->globalLink(BclLinkType::ParticipantAccess),
                'certificate' => $bcl->globalLink(BclLinkType::Certificate),
                'events' => $bcl->globalLink(BclLinkType::Registration),
            ]),
            'branding' => fn () => array_filter([
                'logo' => PublicPresenter::imageUrl($settings->get('branding.logo_path')),
                'logo_dark' => PublicPresenter::imageUrl($settings->get('branding.logo_dark_path')),
            ]),
            'navigation' => fn () => $this->navigation($locale),
            'translations' => fn () => $this->translations($locale),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
        ];
    }

    protected function whatsappUrl(SettingsRepository $settings): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $settings->get('contact.whatsapp'));

        if (! $number) {
            return null;
        }

        $message = (string) $settings->get('contact.whatsapp_message', '');

        return 'https://wa.me/'.$number.($message ? '?text='.rawurlencode($message) : '');
    }

    /** @return array<string, mixed> */
    /** Called when divisions or services change in InspireONE. */
    public static function flushNavigationCache(): void
    {
        foreach (array_keys(config('app.supported_locales', ['en' => 'English'])) as $locale) {
            Cache::forget("nav.divisions.{$locale}");
        }
    }

    protected function navigation(string $locale): array
    {
        return Cache::remember("nav.divisions.{$locale}", now()->addMinutes(10), fn () => [
            'solutions' => BusinessDivision::query()->active()->ordered()->with('translations')->get()
                ->map(fn (BusinessDivision $d) => [
                    'name' => $d->translate('name'),
                    'slug' => $d->slug,
                    'tagline' => $d->translate('tagline'),
                    'icon' => $d->icon,
                    'type' => $d->type->value,
                    'href' => '/solutions/'.$d->slug,
                ])->values()->all(),
        ]);
    }

    /** @return array<string, string> */
    protected function translations(string $locale): array
    {
        if ($locale === 'en') {
            return [];
        }

        $path = lang_path("{$locale}.json");

        return File::exists($path) ? (json_decode(File::get($path), true) ?: []) : [];
    }
}
