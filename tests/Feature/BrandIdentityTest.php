<?php

namespace Tests\Feature;

use App\Modules\Crm\Models\Inquiry;
use App\Modules\Crm\Notifications\InquiryReceivedConfirmation;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\HomepageSectionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Brand Identity Guideline v1.0: logo files, icons, theme colours and fonts stay wired up. */
class BrandIdentityTest extends TestCase
{
    use RefreshDatabase;

    public static function logoFiles(): array
    {
        return array_map(fn ($file) => [$file], [
            'images/brand/logo-primary.svg',
            'images/brand/logo-primary-reverse.svg',
            'images/brand/logo-horizontal.svg',
            'images/brand/logo-horizontal-reverse.svg',
            'images/brand/logo-horizontal-pink.svg',
            'images/brand/logo-stacked.svg',
            'images/brand/logo-stacked-reverse.svg',
            'images/brand/logo-mark.svg',
            'images/brand/logo-mark-reverse.svg',
            'favicon.svg',
            'images/brand/inspireone.svg',
            'images/brand/inspireone-reverse.svg',
            'images/brand/inspireone-mark.svg',
            'images/brand/inspireone-favicon.svg',
            'images/brand/inspireone-icon.svg',
        ]);
    }

    #[DataProvider('logoFiles')]
    public function test_logo_files_are_self_contained_svgs_in_brand_colours(string $file): void
    {
        $svg = file_get_contents(public_path($file));

        $this->assertNotFalse(simplexml_load_string($svg), "{$file} is not valid XML");
        // Text is outlined: the logos must not depend on fonts installed on the viewer's device.
        $this->assertStringNotContainsString('<text', $svg);
        $this->assertDoesNotMatchRegularExpression('/<(script|image|use)\b|href=/i', $svg);
        $this->assertMatchesRegularExpression('/#(FF2B83|FFFFFF)/i', $svg);
    }

    public function test_the_vue_mark_uses_the_same_traced_artwork_as_the_logo_files(): void
    {
        preg_match("/MARK_INK = '([^']+)'/", file_get_contents(resource_path('js/lib/brandMark.js')), $ink);

        $this->assertNotEmpty($ink[1] ?? null);
        $this->assertStringContainsString($ink[1], file_get_contents(public_path('images/brand/logo-mark.svg')));
        $this->assertStringContainsString($ink[1], file_get_contents(public_path('images/brand/logo-primary.svg')));
    }

    public function test_icons_and_structured_data_use_the_brand_files(): void
    {
        $this->seed([SettingsSeeder::class, BusinessDivisionSeeder::class, HomepageSectionSeeder::class]);

        $this->assertFileExists(public_path('apple-touch-icon.png'));
        $this->assertFileExists(public_path('images/brand/logo-mark-512.png'));

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="theme-color" content="#000000">', false)
            ->assertSee(asset('apple-touch-icon.png'), false)
            ->assertSee('images\/brand\/logo-mark-512.png', false);
    }

    public function test_error_pages_use_the_brand_logo_and_local_font(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee(asset('images/brand/logo-horizontal-reverse.svg'), false)
            ->assertSee(asset('fonts/montserrat/montserrat.css'), false)
            ->assertSee('#FF2B83', false);
    }

    public function test_admin_login_uses_the_brand_logo_and_local_montserrat(): void
    {
        $this->assertFileExists(public_path('fonts/montserrat/montserrat-latin-wght-normal.woff2'));

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee(asset('images/brand/inspireone.svg'), false)
            ->assertSee(asset('images/brand/inspireone-reverse.svg'), false)
            ->assertSee(asset('images/brand/inspireone-favicon.svg'), false)
            ->assertSee(asset('images/brand/inspireone-icon-180.png'), false)
            ->assertSee(asset('fonts/montserrat/montserrat.css'), false)
            ->assertDontSee('fonts.googleapis.com')
            ->assertDontSee('fonts.bunny.net');
    }

    public function test_the_inspireone_app_icons_exist_in_the_sizes_it_names(): void
    {
        $manifest = json_decode(file_get_contents(public_path('inspireone.webmanifest')), true);

        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }
        $this->assertSame(180, getimagesize(public_path('images/brand/inspireone-icon-180.png'))[0]);
    }

    public function test_notification_emails_use_the_brand_mail_theme(): void
    {
        $inquiry = Inquiry::factory()->create();

        $html = (string) (new InquiryReceivedConfirmation($inquiry))->toMail($inquiry->customer)->render();

        $this->assertStringContainsString('#e0006f', $html); // primary button, white text 4.8:1
        $this->assertStringContainsString('#ff2b83', $html); // brand bar
    }
}
