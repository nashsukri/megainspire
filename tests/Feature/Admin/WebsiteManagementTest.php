<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\CmsPages\Pages\CreateCmsPage;
use App\Filament\Resources\CmsPages\Pages\EditCmsPage;
use App\Filament\Resources\HomepageSections\Pages\EditHomepageSection;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Models\User;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Catalogue\Models\Service;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\HomepageSection;
use App\Modules\Cms\Models\Testimonial;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Portfolio\Models\PortfolioProject;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\HomepageSectionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WebsiteManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, BusinessDivisionSeeder::class, CmsPageSeeder::class, HomepageSectionSeeder::class]);
        Filament::setCurrentPanel('admin');
    }

    private function actingAsRole(RoleName $role): User
    {
        $user = User::factory()->withRole($role->value)->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_every_website_management_screen_renders_for_an_administrator(): void
    {
        $this->actingAsRole(RoleName::Administrator);
        $project = PortfolioProject::factory()->create();
        $division = BusinessDivision::firstOrFail();

        foreach ([
            '/admin/cms-pages', '/admin/cms-pages/create', '/admin/cms-pages/'.CmsPage::value('id').'/edit',
            '/admin/homepage-sections', '/admin/homepage-sections/'.HomepageSection::value('id').'/edit',
            '/admin/banners', '/admin/banners/create',
            '/admin/services', '/admin/services/create', '/admin/services/'.Service::value('id').'/edit',
            '/admin/business-divisions', '/admin/business-divisions/'.$division->id.'/edit',
            '/admin/portfolio-projects', '/admin/portfolio-projects/create', '/admin/portfolio-projects/'.$project->id.'/edit',
            '/admin/media-posts', '/admin/media-posts/create',
            '/admin/testimonials', '/admin/testimonials/create',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin/business-divisions/create')->assertNotFound();
        $this->get('/admin/business-divisions/'.$division->slug.'/edit')->assertNotFound();
    }

    public function test_roles_without_content_permissions_cannot_open_website_management(): void
    {
        $this->actingAsRole(RoleName::FinanceOfficer);

        $this->get('/admin/cms-pages')->assertForbidden();
        $this->get('/admin/portfolio-projects/create')->assertForbidden();
    }

    public function test_page_is_created_with_a_translation_and_sanitised_body(): void
    {
        $this->actingAsRole(RoleName::Administrator);

        Livewire::test(CreateCmsPage::class)
            ->fillForm([
                'title' => 'Careers',
                'slug' => 'careers',
                'template' => 'default',
                'status' => PublishStatus::Published,
                'body' => '<p>Join us</p><script>alert(1)</script>',
                'ms_title' => 'Kerjaya',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = CmsPage::where('slug', 'careers')->sole();
        $this->assertStringNotContainsString('<script', $page->body);
        $this->assertSame('Kerjaya', $page->storedTranslation('title', 'ms'));

        $this->get('/pages/careers')->assertOk();
        $this->withSession(['locale' => 'ms'])->get('/pages/careers')->assertSee('Kerjaya');
    }

    public function test_routed_pages_cannot_be_deleted_or_re_slugged(): void
    {
        $this->actingAsRole(RoleName::SuperAdmin);
        $privacy = CmsPage::where('slug', 'privacy-policy')->sole();

        Livewire::test(EditCmsPage::class, ['record' => $privacy->id])
            ->assertActionHidden(DeleteAction::class)
            ->assertFormFieldIsDisabled('slug');

        $this->get('/pages/privacy-policy')->assertRedirect('/privacy-policy');
    }

    public function test_homepage_section_rejects_invalid_json(): void
    {
        $this->actingAsRole(RoleName::Administrator);
        $section = HomepageSection::whereNotNull('content')->firstOrFail();

        Livewire::test(EditHomepageSection::class, ['record' => $section->id])
            ->fillForm(['content' => '{not json'])
            ->call('save')
            ->assertHasFormErrors(['content']);

        Livewire::test(EditHomepageSection::class, ['record' => $section->id])
            ->fillForm(['title' => 'Updated title'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Updated title', $section->fresh()->title);
        $this->assertIsArray($section->fresh()->content);
    }

    public function test_testimonial_cannot_be_published_without_consent(): void
    {
        $this->actingAsRole(RoleName::Administrator);

        Livewire::test(CreateTestimonial::class)
            ->fillForm(['quote' => 'Great work.', 'author_name' => 'A. Client', 'consent_obtained' => false, 'is_published' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertFalse(Testimonial::sole()->is_published);
    }
}
