<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Core\Support\RichText;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Integrations\Bcl\BclLinkService;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\HomepageSectionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Regression tests for security-sensitive helpers and boundaries. */
class SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class]);
    }

    /** @return array<string, array{string, bool}> */
    public static function bclUrls(): array
    {
        return [
            'main host' => ['https://main.bcl.my/e/summit', true],
            'apex host' => ['https://bcl.my/x', true],
            'subdomain' => ['https://events.bcl.my/x', true],
            'upper case host' => ['https://MAIN.BCL.MY/x', true],
            'plain http' => ['http://main.bcl.my/e/summit', false],
            'look-alike suffix' => ['https://bcl.my.evil.example/x', false],
            'look-alike prefix' => ['https://evilbcl.my/x', false],
            'userinfo trick' => ['https://bcl.my@evil.example/x', false],
            'javascript scheme' => ['javascript:alert(1)//bcl.my', false],
            'protocol relative' => ['//main.bcl.my/x', false],
            'empty' => ['', false],
            'not a url' => ['main.bcl.my/e/summit', false],
        ];
    }

    #[DataProvider('bclUrls')]
    public function test_only_https_links_on_bcl_hosts_are_allowed(string $url, bool $allowed): void
    {
        $this->assertSame($allowed, app(BclLinkService::class)->isAllowedUrl($url));
    }

    public function test_extra_bcl_hosts_from_settings_are_allowed_exactly(): void
    {
        app(SettingsRepository::class)->set('bcl.extra_allowed_hosts', ['tickets.partner.example']);

        $this->assertTrue(app(BclLinkService::class)->isAllowedUrl('https://tickets.partner.example/a'));
        $this->assertFalse(app(BclLinkService::class)->isAllowedUrl('https://partner.example/a'));
    }

    public function test_rich_text_sanitiser_removes_script_vectors(): void
    {
        $dirty = '<p onclick="steal()">Hello <strong>world</strong></p>'
            .'<script>alert(1)</script><img src="x" onerror="alert(2)">'
            .'<a href="javascript:alert(3)">bad</a><a href="https://example.com">good</a>'
            .'<iframe src="https://evil.example"></iframe><p style="position:fixed">styled</p>'
            .'<svg><script>alert(4)</script></svg><style>body{display:none}</style>';

        $clean = RichText::sanitize($dirty);

        foreach (['<script', 'onclick', 'onerror', 'javascript:', '<iframe', 'style=', '<style', '<svg'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $clean);
        }
        $this->assertStringContainsString('<strong>world</strong>', $clean);
        $this->assertStringContainsString('<a href="https://example.com" rel="noopener noreferrer">good</a>', $clean);
        $this->assertNull(RichText::sanitize('   '));
    }

    public function test_translations_are_sanitised_and_fall_back_to_english(): void
    {
        $this->seed([BusinessDivisionSeeder::class, HomepageSectionSeeder::class]);
        $page = CmsPage::create(['slug' => 'careers', 'title' => 'Careers', 'body' => '<p>English body</p>', 'template' => 'default', 'status' => PublishStatus::Published]);

        $page->setTranslation('body', 'ms', '<p>Badan</p><script>alert(1)</script>');
        $this->assertSame('<p>Badan</p>', $page->storedTranslation('body', 'ms'));

        $this->get('/ms/pages/careers')->assertInertia(fn (Assert $p) => $p
            ->where('page.title', 'Careers')
            ->where('page.body', '<p>Badan</p>'));

        $page->setTranslation('body', 'ms', '  ');
        $this->assertNull($page->storedTranslation('body', 'ms'));
        $this->get('/ms/pages/careers')->assertInertia(fn (Assert $p) => $p->where('page.body', '<p>English body</p>'));
    }

    public function test_admin_login_is_rate_limited(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('admin');
        $user = User::factory()->withRole(RoleName::Administrator->value)->create(['email' => 'staff@example.test']);

        foreach (range(1, 5) as $i) {
            Livewire::test(Login::class)
                ->fillForm(['email' => 'staff@example.test', 'password' => 'wrong-password'])
                ->call('authenticate')
                ->assertHasFormErrors(['email']);
        }

        Livewire::test(Login::class)
            ->fillForm(['email' => 'staff@example.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertNotified();

        $this->assertGuest();
    }

    public function test_public_pages_never_expose_settings_meant_for_staff(): void
    {
        $this->seed([BusinessDivisionSeeder::class, HomepageSectionSeeder::class]);
        $settings = app(SettingsRepository::class);
        $settings->set('contact.notification_email', 'internal-inbox@example.test');
        $settings->set('bcl.extra_allowed_hosts', ['hidden-host.example']);

        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString('internal-inbox@example.test', $html);
        $this->assertStringNotContainsString('hidden-host.example', $html);
        $this->assertStringNotContainsString('APP_KEY', $html);
    }
}
