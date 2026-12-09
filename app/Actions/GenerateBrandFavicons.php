<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BrandLogo;
use App\Support\BrandingTheme;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Generate favicon/PWA icon set from the primary brand logo.
 */
final class GenerateBrandFavicons
{
    /**
     * @return array<string, string>|null Relative paths on the public disk, or null when unavailable.
     */
    public static function run(): ?array
    {
        try {
            if (! extension_loaded('gd')) {
                return null;
            }

            $primary = BrandLogo::query()
                ->active()
                ->where('is_primary', true)
                ->first()
                ?? BrandLogo::query()->active()->ordered()->first();

            $sourcePath = $primary?->absolute_path;

            if ($sourcePath === null || ! is_file($sourcePath)) {
                return null;
            }

            $imageInfo = @getimagesize($sourcePath);

            if ($imageInfo === false) {
                return null;
            }

            $source = match ($imageInfo['mime'] ?? null) {
                'image/png' => @imagecreatefrompng($sourcePath),
                'image/jpeg' => @imagecreatefromjpeg($sourcePath),
                'image/webp' => @imagecreatefromwebp($sourcePath),
                default => false,
            };

            if ($source === false) {
                return null;
            }

            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            $paths = [];

            $sizes = [
                'favicon-32.png' => 32,
                'apple-touch-icon.png' => 180,
                'icon-192.png' => 192,
                'icon-512.png' => 512,
            ];

            foreach ($sizes as $filename => $size) {
                $canvas = imagecreatetruecolor($size, $size);
                $white = imagecolorallocate($canvas, 255, 255, 255);
                imagefill($canvas, 0, 0, $white);

                $scale = min(($size * 0.8) / $sourceWidth, ($size * 0.8) / $sourceHeight);
                $targetWidth = max(1, (int) round($sourceWidth * $scale));
                $targetHeight = max(1, (int) round($sourceHeight * $scale));
                $offsetX = (int) round(($size - $targetWidth) / 2);
                $offsetY = (int) round(($size - $targetHeight) / 2);

                imagecopyresampled($canvas, $source, $offsetX, $offsetY, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);

                ob_start();
                imagepng($canvas, null, 9);
                $png = (string) ob_get_clean();

                imagedestroy($canvas);

                $relativePath = 'branding/favicons/'.$filename;
                Storage::disk('public')->put($relativePath, $png);
                $paths[$filename] = $relativePath;
            }

            imagedestroy($source);

            BrandingTheme::forgetCache();

            return $paths;
        } catch (Throwable) {
            return null;
        }
    }
}
