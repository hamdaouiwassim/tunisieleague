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
        $realPath = $file->getRealPath();
        $raw = $realPath ? @file_get_contents($realPath) : false;

        if ($raw === false) {
            return $file->store($directory, $disk);
        }

        $stored = $this->compressRawToWebp(
            $raw,
            $directory,
            $disk,
            $quality,
            $maxWidth,
            $maxHeight,
            $maxBytes,
            $realPath ?: ''
        );

        return $stored ?? $file->store($directory, $disk);
    }

    public function recompressStoredAsWebp(
        string $existingPath,
        string $directory,
        string $disk = 'public',
        int $quality = 72,
        int $maxWidth = 1200,
        int $maxHeight = 900,
        int $maxBytes = 102400
    ): ?string {
        $storage = Storage::disk($disk);
        if (! $storage->exists($existingPath)) {
            return null;
        }

        $isWebp = str_ends_with(strtolower($existingPath), '.webp');
        $currentSize = $storage->size($existingPath);
        if ($isWebp && $currentSize <= $maxBytes) {
            return null;
        }

        $raw = $storage->get($existingPath);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $newPath = $this->compressRawToWebp(
            $raw,
            $directory,
            $disk,
            $quality,
            $maxWidth,
            $maxHeight,
            $maxBytes
        );

        if ($newPath === null) {
            return null;
        }

        if ($isWebp && $storage->size($newPath) >= $currentSize) {
            $storage->delete($newPath);

            return null;
        }

        $storage->delete($existingPath);

        return $newPath;
    }

    private function compressRawToWebp(
        string $raw,
        string $directory,
        string $disk,
        int $quality,
        int $maxWidth,
        int $maxHeight,
        int $maxBytes,
        string $orientationPath = ''
    ): ?string {
        if (! function_exists('imagewebp')) {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if (! $image) {
            return null;
        }

        $image = $this->fixOrientation($image, $orientationPath);

        if (function_exists('imagepalettetotruecolor') && ! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $image = $this->resizeToFit($image, $maxWidth, $maxHeight);

        imagealphablending($image, true);
        imagesavealpha($image, true);

        $webpData = $this->encodeCompressedWebp($image, $quality, $maxBytes);
        unset($image);

        if ($webpData === null) {
            return null;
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
            35,
        ], fn (int $q) => $q >= 30));

        $bestData = null;
        $working = $image;

        foreach ([1.0, 0.8, 0.65] as $scale) {
            if ($scale < 1.0) {
                $targetW = max(1, (int) round(imagesx($image) * $scale));
                $targetH = max(1, (int) round(imagesy($image) * $scale));
                $working = $this->resizeToFit($image, $targetW, $targetH);
            }

            foreach ($qualities as $q) {
                ob_start();
                $encoded = imagewebp($working, null, $q);
                $data = ob_get_clean();

                if (! $encoded || $data === false || $data === '') {
                    continue;
                }

                if ($bestData === null || strlen($data) < strlen($bestData)) {
                    $bestData = $data;
                }

                if (strlen($data) <= $maxBytes) {
                    return $data;
                }
            }
        }

        return $bestData;
    }
}
