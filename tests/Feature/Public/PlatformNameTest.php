<?php

namespace Tests\Feature\Public;

use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\HomepageSectionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The digital event platform is not named on the public website (client request). Links to it still work: only
 * the wording is generic ("our digital event platform", "secure online registration").
 */
class PlatformNameTest extends TestCase
{
    use RefreshDatabase;

    public static function publicPages(): array
    {
        $paths = ['/', '/solutions', '/solutions/digital-event-solutions', '/events', '/get-a-proposal', '/about-us',
            '/event-consultancy', '/privacy-policy', '/terms-and-conditions'];

        return collect($paths)->flatMap(fn ($path) => [
            "en {$path}" => [$path],
            "ms {$path}" => [rtrim('/ms'.$path, '/')],
        ])->all();
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_do_not_name_the_platform(string $path): void
    {
        $this->seed([SettingsSeeder::class, BusinessDivisionSeeder::class, HomepageSectionSeeder::class, CmsPageSeeder::class]);

        // Case-sensitive on purpose: lower-case link addresses (https://…bcl.my/…) are allowed.
        $this->get($path)->assertOk()->assertDontSee('BCL');
    }

    public function test_interface_strings_do_not_name_the_platform(): void
    {
        $translations = json_decode(file_get_contents(lang_path('ms.json')), true);
        foreach ($translations as $english => $malay) {
            $this->assertStringNotContainsString('BCL', $english.' '.$malay);
        }

        // Every visitor-facing string in the Vue pages goes through t('…').
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('js')));
        $checked = 0;
        foreach ($files as $file) {
            if ($file->getExtension() !== 'vue') {
                continue;
            }
            $checked++;
            preg_match_all("/\\bt\\('((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file->getPathname()), $strings);
            foreach ($strings[1] as $string) {
                $this->assertStringNotContainsString('BCL', $string, $file->getFilename());
            }
        }
        $this->assertGreaterThan(30, $checked);
    }
}
