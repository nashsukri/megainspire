<?php

namespace Tests\Feature;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Catalogue\Support\DefaultDivisionImage;
use App\Support\PublicPresenter;
use Database\Seeders\BusinessDivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DivisionDefaultImageTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'zz-test-division';

    protected function tearDown(): void
    {
        foreach ([...DefaultDivisionImage::WIDTHS] as $w) {
            @unlink(DefaultDivisionImage::path(self::SLUG, $w));
        }
        foreach (glob(public_path(DefaultDivisionImage::DIRECTORY.'/'.self::SLUG.'.*')) ?: [] as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function original(int $width, int $height, string $ext = 'jpg'): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 43, 131));
        $path = public_path(DefaultDivisionImage::DIRECTORY.'/'.self::SLUG.'.'.$ext);
        @mkdir(dirname($path), 0755, true);
        $ext === 'png' ? imagepng($image, $path) : imagejpeg($image, $path, 90);

        return $path;
    }

    public function test_build_writes_three_webp_sizes_cropped_to_three_by_two(): void
    {
        $widths = DefaultDivisionImage::build($this->original(2400, 1800), self::SLUG);

        $this->assertSame([480, 960, 1600], $widths);
        foreach ([480 => 320, 960 => 640, 1600 => 1067] as $w => $h) {
            [$actualW, $actualH, $type] = getimagesize(DefaultDivisionImage::path(self::SLUG, $w));
            $this->assertSame([$w, $h, IMAGETYPE_WEBP], [$actualW, $actualH, $type]);
        }
    }

    public function test_small_originals_are_not_upscaled(): void
    {
        $this->assertSame([480], DefaultDivisionImage::build($this->original(700, 467, 'png'), self::SLUG));
        $this->assertFileDoesNotExist(DefaultDivisionImage::path(self::SLUG, 960));

        // A tiny original still produces the smallest file, at its own size.
        $this->assertSame([480], DefaultDivisionImage::build($this->original(300, 200), self::SLUG));
        $this->assertSame(300, getimagesize(DefaultDivisionImage::path(self::SLUG, 480))[0]);
    }

    public function test_command_converts_originals_and_removes_them(): void
    {
        $original = $this->original(1600, 1067);

        $this->artisan('images:division-defaults')->assertSuccessful();

        $this->assertFileDoesNotExist($original);
        $this->assertFileExists(DefaultDivisionImage::path(self::SLUG, 960));
    }

    public function test_cards_use_the_default_photo_until_one_is_uploaded(): void
    {
        $this->seed(BusinessDivisionSeeder::class);
        $division = BusinessDivision::where('slug', 'events')->first();
        $division->slug = self::SLUG;

        $this->assertNull(PublicPresenter::division($division)['image'], 'no default yet: icon placeholder');

        DefaultDivisionImage::build($this->original(2000, 1333), self::SLUG);
        $data = PublicPresenter::division($division);
        $this->assertStringEndsWith('/images/divisions/'.self::SLUG.'-1600w.webp', $data['image']);
        $this->assertStringContainsString(self::SLUG.'-480w.webp 480w', $data['image_srcset']);

        $division->image_path = 'divisions/uploaded.jpg';
        $this->assertStringEndsWith('/storage/divisions/uploaded.jpg', PublicPresenter::division($division)['image']);
    }

    public function test_invalid_slugs_are_refused(): void
    {
        $this->expectException(\RuntimeException::class);
        DefaultDivisionImage::build($this->original(800, 600), '../evil');
    }
}
