<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Services\SettingsRepository;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Builds per-page SEO metadata. Rendered server-side in the root Blade template (so crawlers
 * see it without JavaScript) and shared with Vue for client-side navigation updates.
 */
class Seo
{
    protected ?string $title = null;

    protected ?string $description = null;

    protected ?string $canonical = null;

    protected ?string $image = null;

    protected string $type = 'website';

    protected bool $noindex = false;

    /** @var list<array<string, mixed>> */
    protected array $schemas = [];

    public static function make(): self
    {
        return new self;
    }

    public function title(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function description(?string $description): self
    {
        $this->description = $description ? Str::limit(trim(strip_tags($description)), 160) : null;

        return $this;
    }

    public function canonical(?string $url): self
    {
        $this->canonical = $url;

        return $this;
    }

    public function image(?string $pathOrUrl): self
    {
        if ($pathOrUrl) {
            $this->image = Str::startsWith($pathOrUrl, ['http://', 'https://', '/']) ? url($pathOrUrl) : Storage::disk('public')->url($pathOrUrl);
        }

        return $this;
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function noindex(bool $noindex = true): self
    {
        $this->noindex = $noindex;

        return $this;
    }

    /** @param array<string, mixed> $schema */
    public function schema(array $schema): self
    {
        $this->schemas[] = $schema;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $settings = app(SettingsRepository::class);
        $siteName = $settings->get('company.brand_name') ? 'Mega Inspire' : config('app.name');
        $defaultTitle = $settings->get('seo.default_title', config('app.name'));

        $fullTitle = $this->title ? $this->title.' | '.$siteName : $defaultTitle;
        $canonical = $this->canonical ?? url()->current();

        return [
            'title' => $fullTitle,
            'description' => $this->description ?? $settings->get('seo.default_description'),
            'canonical' => $canonical,
            'image' => $this->image ?? $this->defaultImage($settings),
            'type' => $this->type,
            'robots' => $this->noindex ? 'noindex, nofollow' : 'index, follow',
            // hreflang alternates for indexable pages (English at /, Bahasa Melayu at /ms).
            'alternates' => $this->noindex ? [] : LocaleUrl::alternates(request()),
            'site_name' => $siteName,
            'locale' => app()->getLocale() === 'ms' ? 'ms_MY' : 'en_MY',
            'schemas' => array_merge([$this->organisationSchema($settings)], $this->schemas),
        ];
    }

    protected function defaultImage(SettingsRepository $settings): string
    {
        $path = $settings->get('branding.og_image_path');

        return $path ? Storage::disk('public')->url($path) : asset('images/og-default.png');
    }

    /** @return array<string, mixed> */
    /** Structured data wants E.164-style numbers: a local Malaysian "016-702 2245" becomes "+60 16-702 2245". */
    public static function internationalPhone(?string $phone): ?string
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return null;
        }

        return preg_match('/^0(?=\d)/', $phone) ? '+60 '.substr($phone, 1) : $phone;
    }

    protected function organisationSchema(SettingsRepository $settings): array
    {
        $sameAs = array_values(array_filter($settings->group('social')));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $settings->get('company.legal_name', 'Mega Inspire Enterprise'),
            'alternateName' => $settings->get('company.brand_name', 'MEGA INSPIRE'),
            // SSM business registration number (shown in the footer too).
            'identifier' => $settings->get('company.registration_no'),
            'url' => config('app.url'),
            'logo' => asset('images/brand/logo-mark-512.png'),
            'slogan' => $settings->get('company.tagline'),
            'email' => $settings->get('contact.email'),
            'telephone' => self::internationalPhone($settings->get('contact.phone')),
            'address' => $settings->get('contact.address') ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $settings->get('contact.address'),
                'addressCountry' => 'MY',
            ] : null,
            'areaServed' => 'MY',
            'sameAs' => $sameAs ?: null,
        ]);
    }
}
