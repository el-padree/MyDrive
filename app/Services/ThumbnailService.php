<?php

namespace App\Services;

use RuntimeException;

class ThumbnailService
{
    public function create(string $source, string $destination): array
    {
        $imageInfo = @getimagesize($source);
        if ($imageInfo === false) {
            throw new RuntimeException('The uploaded image could not be decoded.');
        }

        [$width, $height, $type] = $imageInfo;
        if ($width < 1 || $height < 1 || $width * $height > 40000000) {
            throw new RuntimeException('The image dimensions are invalid or exceed the 40-megapixel limit.');
        }
        $this->ensureMemoryCapacity($width, $height);

        $decoder = match ($type) {
            IMAGETYPE_JPEG => 'imagecreatefromjpeg',
            IMAGETYPE_PNG => 'imagecreatefrompng',
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? 'imagecreatefromwebp' : null,
            default => null,
        };

        if ($decoder === null || ! function_exists($decoder)) {
            throw new RuntimeException('GD with JPEG, PNG, and WebP support is required to create image thumbnails.');
        }

        $sourceImage = @$decoder($source);
        if ($sourceImage === false) {
            throw new RuntimeException('The uploaded image could not be decoded by GD.');
        }

        $scale = min(1, 450 / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $thumbnail = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($thumbnail === false) {
            imagedestroy($sourceImage);
            throw new RuntimeException('GD could not allocate a thumbnail image.');
        }

        imagealphablending($thumbnail, false);
        imagesavealpha($thumbnail, true);
        $transparent = function_exists('imagewebp')
            ? imagecolorallocatealpha($thumbnail, 0, 0, 0, 127)
            : imagecolorallocatealpha($thumbnail, 255, 255, 255, 0);
        imagefilledrectangle($thumbnail, 0, 0, $targetWidth, $targetHeight, $transparent);

        if (! imagecopyresampled($thumbnail, $sourceImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height)) {
            imagedestroy($sourceImage);
            imagedestroy($thumbnail);
            throw new RuntimeException('GD failed to resize the uploaded image.');
        }

        $written = function_exists('imagewebp')
            ? imagewebp($thumbnail, $destination, 78)
            : imagejpeg($thumbnail, $destination, 82);

        imagedestroy($sourceImage);
        imagedestroy($thumbnail);

        if (! $written) {
            throw new RuntimeException('GD failed to write the thumbnail.');
        }

        return [
            'width' => $width,
            'height' => $height,
        ];
    }

    private function ensureMemoryCapacity(int $width, int $height): void
    {
        $limit = trim((string) ini_get('memory_limit'));
        if ($limit === '' || $limit === '-1') {
            return;
        }

        $unit = strtolower(substr($limit, -1));
        $value = (int) $limit;
        $limitBytes = match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };
        $estimatedBytes = memory_get_usage(true) + ($width * $height * 5);

        if ($estimatedBytes > $limitBytes * 0.8) {
            throw new RuntimeException('The image is too large to thumbnail within the configured PHP memory limit.');
        }
    }
}
