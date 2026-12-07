<?php

namespace Tests\Feature;

use App\Modules\Core\Services\ResponsiveImages;
use App\Modules\Events\Models\Event;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\HomepageSectionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ResponsiveImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function upload(string $path, int $width, int $height): string
    {
        Storage::disk('public')->putFileAs(dirname($path), UploadedFile::fake()->image(basename($path), $width, $height), basename($path));

        return $path;
    }

    public function test_variants_are_created_below_the_original_width(): void
    {
        $path = $this->upload('events/banner.jpg', 1200, 600);

        $this->assertSame([480, 960], app(ResponsiveImages::class)->generate($path));

        Storage::disk('public')->assertExists('events/variants/banner-480w.webp');
        Storage::disk('public')->assertExists('events/variants/banner-960w.webp');
        Storage::disk('public')->assertMissing('events/variants/banner-1600w.webp');
        [$w, $h] = getimagesize(Storage::disk('public')->path('events/variants/banner-480w.webp'));
        $this->assertSame([480, 240], [$w, $h]);

        $srcset = app(ResponsiveImages::class)->srcset($path);
        $this->assertStringContainsString('banner-480w.webp 480w', $srcset);
        $this->assertStringEndsWith('banner.jpg 1200w', $srcset);
    }

    public function test_saving_a_model_generates_variants_and_replacing_removes_old_ones(): void
    {
        $this->seed([SettingsSeeder::class, BusinessDivisionSeeder::class, HomepageSectionSeeder::class]);
        $first = $this->upload('events/first.png', 1000, 500);
        $second = $this->upload('events/second.webp', 2000, 1000);

        $event = Event::factory()->create(['banner_path' => $first]);
        Storage::disk('public')->assertExists('events/variants/first-960w.webp');

        $event->update(['banner_path' => $second]);
        Storage::disk('public')->assertMissing('events/variants/first-960w.webp');
        Storage::disk('public')->assertExists('events/variants/second-1600w.webp');

        $this->get('/events/'.$event->slug)->assertInertia(fn (Assert $page) => $page
            ->where('event.image_srcset', fn ($s) => str_contains($s, 'second-480w.webp 480w') && str_contains($s, 'second.webp 2000w')));
    }

    public function test_invalid_or_non_image_files_are_ignored(): void
    {
        Storage::disk('public')->put('events/broken.jpg', 'not an image');

        $this->assertSame([], app(ResponsiveImages::class)->generate('events/broken.jpg'));
        $this->assertSame([], app(ResponsiveImages::class)->generate('missing.jpg'));
        $this->assertSame([], app(ResponsiveImages::class)->generate('docs/file.pdf'));
        $this->assertNull(app(ResponsiveImages::class)->srcset('events/broken.jpg'));
    }

    public function test_backfill_command_runs(): void
    {
        $this->artisan('images:variants')->assertSuccessful();
    }
}
