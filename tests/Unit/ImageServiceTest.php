<?php

namespace Tests\Unit;

use App\Services\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageServiceTest extends TestCase
{
    public function test_store_as_webp_resizes_oversized_images_and_compresses(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is not available.');
        }

        Storage::fake('public');

        $file = UploadedFile::fake()->image('large-photo.png', 2400, 1800);
        $path = app(ImageService::class)->storeAsWebp($file, 'thumbnails');

        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);

        $stored = Storage::disk('public')->get($path);
        $info = getimagesizefromstring($stored);

        $this->assertNotFalse($info);
        $this->assertSame(1600, $info[0]);
        $this->assertSame(1200, $info[1]);
        $this->assertSame('image/webp', $info['mime']);
    }
}
