<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageService
{
    /**
     * Convert an uploaded image to WebP and store it on the given disk.
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $directory,
        string $disk = 'public',
        int $quality = 85
    ): string {
        if (! function_exists('imagewebp')) {
            return $file->store($directory, $disk);
        }

        $raw = @file_get_contents($file->getRealPath());
        $image = $raw !== false ? @imagecreatefromstring($raw) : false;

        if (! $image) {
            return $file->store($directory, $disk);
        }

        if (function_exists('imagepalettetotruecolor') && ! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        ob_start();
        $encoded = imagewebp($image, null, $quality);
        $webpData = ob_get_clean();
        unset($image);

        if (! $encoded || $webpData === false || $webpData === '') {
            return $file->store($directory, $disk);
        }

        $path = trim($directory, '/') . '/' . Str::random(40) . '.webp';
        Storage::disk($disk)->put($path, $webpData);

        return $path;
    }
}
