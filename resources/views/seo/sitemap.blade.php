{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($entries as $entry)
@foreach ($locales as $locale)
    <url>
        <loc>{{ \App\Modules\Core\Support\LocaleUrl::to($entry['path'], $locale) }}</loc>
@if ($entry['lastmod'])
        <lastmod>{{ $entry['lastmod']->toAtomString() }}</lastmod>
@endif
@foreach ($locales as $alternate)
        <xhtml:link rel="alternate" hreflang="{{ $alternate }}" href="{{ \App\Modules\Core\Support\LocaleUrl::to($entry['path'], $alternate) }}"/>
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ \App\Modules\Core\Support\LocaleUrl::to($entry['path'], \App\Modules\Core\Support\LocaleUrl::DEFAULT) }}"/>
    </url>
@endforeach
@endforeach
</urlset>
