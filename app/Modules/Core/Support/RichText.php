<?php

namespace App\Modules\Core\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Throwable;

/**
 * Sanitises staff-authored rich text (CMS pages, portfolio and event descriptions) before it is
 * rendered with v-html. Allows formatting, headings, lists, links, images and tables only;
 * scripts, event handlers, iframes, styles and non-http(s) URLs are removed.
 *
 * If the full sanitizer cannot run on a host (e.g. a PHP extension it relies on — dom, mbstring,
 * filter — is missing on shared hosting), pages must still render: the error is reported and a
 * stricter fallback keeps basic formatting with no attributes at all.
 */
final class RichText
{
    private static ?HtmlSanitizerInterface $sanitizer = null;

    /** Formatting kept by the fallback; every attribute is removed, so nothing executable survives. */
    private const FALLBACK_TAGS = '<p><br><strong><b><em><i><u><s><ul><ol><li><h2><h3><h4><h5><h6><blockquote><table><thead><tbody><tr><th><td><hr>';

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        try {
            return self::sanitizer()->sanitize($html);
        } catch (Throwable $e) {
            report($e);

            return self::fallback($html);
        }
    }

    /** Text-only formatting: allowed tags without any attributes; everything else is stripped. */
    public static function fallback(string $html): string
    {
        // Drop the contents of elements that are never text (scripts, styles, embedded objects).
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|template|noscript|svg|math)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = strip_tags($html, self::FALLBACK_TAGS);

        // Rebuild every remaining tag without attributes: <p class=x onclick=y> → <p>.
        return (string) preg_replace('#<(/?)([a-z][a-z0-9]*)\b[^>]*>#i', '<$1$2>', $html);
    }

    private static function sanitizer(): HtmlSanitizerInterface
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowMediaSchemes(['https', 'http'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->dropElement('style')
            ->dropAttribute('style', '*')
            ->dropAttribute('class', '*')
            ->withMaxInputLength(200_000);

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
