<?php

namespace Tests\Feature\Public;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Core\Support\Seo;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\HomepageSectionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, BusinessDivisionSeeder::class, HomepageSectionSeeder::class]);
    }

    public function test_official_contact_details_are_shown_on_every_page(): void
    {
        foreach (['/', '/ms/contact-us'] as $path) {
            $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page
                ->where('contact.email', 'hello@megainspire.com.my')
                ->where('contact.phone', '016-702 2245')
                ->where('contact.address', '395-B (Level 1), Jalan Tok Guru, 15400 Kota Bharu, Kelantan, MALAYSIA')
                ->where('contact.business_hours', 'Sun – Thu | 9:00am – 6:00pm')
                ->where('contact.whatsapp_url', fn (string $url) => str_starts_with($url, 'https://wa.me/60167022245?text=')));
        }
    }

    public function test_structured_data_uses_the_international_phone_number(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringContainsString('"telephone":"+60 16-702 2245"', $html);
        $this->assertStringContainsString('"email":"hello@megainspire.com.my"', $html);
        $this->assertStringContainsString('Jalan Tok Guru', $html);
    }

    public function test_phone_numbers_are_converted_only_when_local(): void
    {
        $this->assertSame('+60 16-702 2245', Seo::internationalPhone('016-702 2245'));
        $this->assertSame('+60 3-1234 5678', Seo::internationalPhone('+60 3-1234 5678'));
        $this->assertNull(Seo::internationalPhone(''));
        $this->assertNull(Seo::internationalPhone(null));
    }

    public function test_reseeding_never_overwrites_details_edited_in_inspireone(): void
    {
        Setting::query()->where(['group' => 'contact', 'key' => 'phone'])->update(['value' => json_encode('09-000 0000')]);
        app(SettingsRepository::class)->flush();

        $this->seed(SettingsSeeder::class);

        $this->assertSame('09-000 0000', app(SettingsRepository::class)->get('contact.phone'));
    }

    public function test_ssm_registration_number_is_shared_and_in_structured_data(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('company.registration_no', '201503331299 (002491691-K)'));
        $this->assertStringContainsString('"identifier":"201503331299 (002491691-K)"', $this->get('/ms')->getContent());
    }
}
