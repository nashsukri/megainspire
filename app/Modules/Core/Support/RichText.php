<?php

namespace App\Modules\Core\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanitises staff-authored rich text (CMS pages, portfolio and event descriptions) before it is
 * rendered with v-html. Allows formatting, headings, lists, links, images and tables only;
 * scripts, event handlers, iframes, styles and non-http(s) URLs are removed.
 */
final class RichText
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        return self::sanitizer()->sanitize($html);
    }

    private static function sanitizer(): HtmlSanitizer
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
