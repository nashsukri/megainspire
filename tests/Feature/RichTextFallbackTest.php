<?php

namespace Tests\Feature;

use App\Modules\Core\Support\RichText;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use ReflectionProperty;
use RuntimeException;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Tests\TestCase;

/** CMS pages must render even where the full HTML sanitizer cannot run (shared hosting). */
class RichTextFallbackTest extends TestCase
{
    use RefreshDatabase;

    private ReflectionProperty $slot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->slot = new ReflectionProperty(RichText::class, 'sanitizer');
    }

    protected function tearDown(): void
    {
        $this->slot->setValue(null, null);
        parent::tearDown();
    }

    private function breakSanitizer(): void
    {
        $this->slot->setValue(null, new class implements HtmlSanitizerInterface
        {
            public function sanitize(string $input): string
            {
                throw new RuntimeException('Simulated missing PHP extension');
            }

            public function sanitizeFor(string $element, string $input): string
            {
                throw new RuntimeException('Simulated missing PHP extension');
            }
        });
    }

    public function test_fallback_keeps_formatting_but_removes_anything_executable(): void
    {
        $html = '<h2 onclick="x()">Title</h2><p class="a" style="color:red">Hello <strong>world</strong></p>'
            .'<script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">link</a>'
            .'<iframe src="https://evil"></iframe><style>p{}</style><ul><li>One</li></ul>';

        $out = RichText::fallback($html);

        $this->assertSame('<h2>Title</h2><p>Hello <strong>world</strong></p>link<ul><li>One</li></ul>', $out);
    }

    public function test_pages_still_render_and_the_error_is_reported_when_the_sanitizer_fails(): void
    {
        $this->seed([SettingsSeeder::class, BusinessDivisionSeeder::class, CmsPageSeeder::class]);
        Log::spy();
        $this->breakSanitizer();

        foreach (['/about-us', '/event-consultancy', '/privacy-policy', '/ms/about-us'] as $path) {
            $this->get($path)->assertOk();
        }

        Log::shouldHaveReceived('error')->withArgs(fn ($message) => str_contains((string) $message, 'Simulated missing PHP extension'))->atLeast()->once();
    }
}
