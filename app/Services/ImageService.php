<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageService
{
    /**
     * Convert an uploaded image to compressed WebP (resizing oversized images) and store it.
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $directory,
        string $disk = 'public',
        int $quality = 75,
        int $maxWidth = 1600,
        int $maxHeight = 1600,
        int $maxBytes = 204800
    ): string {
        if (! function_exists('imagewebp')) {
            return $file->store($directory, $disk);
        }

        $realPath = $file->getRealPath();
        $raw = $realPath ? @file_get_contents($realPath) : false;
        $image = $raw !== false ? @imagecreatefromstring($raw) : false;

        if (! $image) {
            return $file->store($directory, $disk);
        }

        $image = $this->fixOrientation($image, $realPath ?: '');

        if (function_exists('imagepalettetotruecolor') && ! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $image = $this->resizeToFit($image, $maxWidth, $maxHeight);

        imagealphablending($image, true);
        imagesavealpha($image, true);

        $webpData = $this->encodeCompressedWebp($image, $quality, $maxBytes);
        unset($image);

        if ($webpData === null) {
            return $file->store($directory, $disk);
        }

        $path = trim($directory, '/') . '/' . Str::random(40) . '.webp';
        Storage::disk($disk)->put($path, $webpData);

        return $path;
    }

    private function fixOrientation(\GdImage $image, string $path): \GdImage
    {
        if ($path === '' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? ($exif['Orientation'] ?? null) : null;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        return $rotated instanceof \GdImage ? $rotated : $image;
    }

    private function resizeToFit(\GdImage $image, int $maxWidth, int $maxHeight): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= $maxWidth && $height <= $maxHeight) {
            return $image;
        }

        $scale = min($maxWidth / $width, $maxHeight / $height);
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $resized = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefilledrectangle($resized, 0, 0, $targetWidth, $targetHeight, $transparent);

        imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        unset($image);

        return $resized;
    }

    private function encodeCompressedWebp(\GdImage $image, int $initialQuality, int $maxBytes): ?string
    {
        $qualities = array_unique(array_filter([
            $initialQuality,
            min($initialQuality, 65),
            min($initialQuality, 55),
            min($initialQuality, 45),
        ], fn (int $q) => $q >= 40));

        $bestData = null;

        foreach ($qualities as $q) {
            ob_start();
            $encoded = imagewebp($image, null, $q);
            $data = ob_get_clean();

            if (! $encoded || $data === false || $data === '') {
                continue;
            }

            $bestData = $data;

            if (strlen($data) <= $maxBytes) {
                return $data;
            }
        }

        return $bestData;
    }
}
