<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\BrandLogo;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class BrandingTheme
{
    private const CACHE_KEY = 'branding_theme.current';

    private const LOGOS_CACHE_KEY = 'branding_theme.logos';

    private const DEFAULT_ACCENT = '#EA580C';

    private const DEFAULT_PHONE = '081234567890';

    private const DEFAULT_EMAIL = 'panitia@jamboreekaina.id';

    /**
     * Get resolved dynamic branding & contact configuration.
     *
     * @return array{
     *     accent: string,
     *     accent_hover: string,
     *     accent_soft: string,
     *     accent_border: string,
     *     accent_fg: string,
     *     accent_rgb: string,
     *     committee_phone: string,
     *     committee_phone_wa: string,
     *     committee_email: string,
     *     socials: array<string, string>,
     * }
     */
    public static function current(): array
    {
        try {
            /** @var array{accent: string, accent_hover: string, accent_soft: string, accent_border: string, accent_fg: string, accent_rgb: string, committee_phone: string, committee_phone_wa: string, committee_email: string, socials: array<string, string>} $resolved */
            $resolved = Cache::remember(self::CACHE_KEY, 300, static fn (): array => self::resolveFromSettings());

            return $resolved;
        } catch (Throwable) {
            return self::buildPalette(self::DEFAULT_ACCENT, self::DEFAULT_PHONE, self::DEFAULT_EMAIL);
        }
    }

    public static function accentHex(): string
    {
        return self::current()['accent'];
    }

    public static function logoUrl(): ?string
    {
        try {
            $path = Setting::get('branding.logo_path');

            if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Get active brand logos ordered for display.
     *
     * @return Collection<int, BrandLogo>
     */
    public static function logos(): Collection
    {
        try {
            // Cache plain attribute arrays: Eloquent collections cannot be
            // safely unserialized from the file cache store.
            /** @var list<array<string, mixed>> $rows */
            $rows = Cache::remember(self::LOGOS_CACHE_KEY, 300, static fn (): array => BrandLogo::query()
                ->active()
                ->ordered()
                ->get()
                ->toArray());

            return BrandLogo::hydrate($rows);
        } catch (Throwable) {
            return new Collection;
        }
    }

    /**
     * Get the primary brand logo, falling back to the first active logo.
     */
    public static function primaryLogo(): ?BrandLogo
    {
        $logos = self::logos();

        return $logos->firstWhere('is_primary', true) ?? $logos->first();
    }

    /**
     * Get the public URL of the primary brand logo (falls back to the legacy setting).
     */
    public static function primaryLogoUrl(): ?string
    {
        $primary = self::primaryLogo();

        if ($primary !== null && $primary->url !== null && $primary->url !== '') {
            return $primary->url;
        }

        return self::logoUrl();
    }

    /**
     * Get public URLs of all active brand logos.
     *
     * @return list<string>
     */
    public static function logoUrls(): array
    {
        /** @var list<string> $urls */
        $urls = self::logos()
            ->map(static fn (BrandLogo $logo): ?string => $logo->url)
            ->filter()
            ->values()
            ->all();

        return $urls;
    }

    /**
     * Get absolute local paths of active brand logos (for PDF rendering).
     *
     * @return list<string>
     */
    public static function logoPaths(): array
    {
        /** @var list<string> $paths */
        $paths = self::logos()
            ->map(static fn (BrandLogo $logo): ?string => $logo->absolute_path)
            ->filter(static fn (?string $path): bool => $path !== null && $path !== '' && is_file($path))
            ->values()
            ->all();

        return $paths;
    }

    /**
     * Get the favicon URL generated from the primary logo, with a static fallback.
     */
    public static function faviconUrl(): string
    {
        try {
            if (Storage::disk('public')->exists('branding/favicons/favicon-32.png')) {
                return Storage::disk('public')->url('branding/favicons/favicon-32.png');
            }
        } catch (Throwable) {
            // Fall through to the static asset.
        }

        return asset('images/brand/favicon-32.png');
    }

    /**
     * Get the Apple touch icon URL generated from the primary logo, with a static fallback.
     */
    public static function appleTouchIconUrl(): string
    {
        try {
            if (Storage::disk('public')->exists('branding/favicons/apple-touch-icon.png')) {
                return Storage::disk('public')->url('branding/favicons/apple-touch-icon.png');
            }
        } catch (Throwable) {
            // Fall through to the static asset.
        }

        return asset('images/brand/apple-touch-icon.png');
    }

    public static function meetsContrastRequirement(string $hex): bool
    {
        $trimmed = strtoupper(trim($hex));
        if (preg_match('/^#([0-9A-F]{3}|[0-9A-F]{6})$/', $trimmed) !== 1) {
            return false;
        }

        $normalized = self::normalizeHex($trimmed);
        [$r, $g, $b] = self::hexToRgb($normalized);
        $lum = self::relativeLuminance($r, $g, $b);

        if ($lum > 0.36) {
            $darkLum = self::relativeLuminance(17, 17, 19); // #111113
            $contrast = ($lum + 0.05) / ($darkLum + 0.05);
        } else {
            $contrast = (1.0 + 0.05) / ($lum + 0.05);
        }

        return $contrast >= 3.0;
    }

    public static function forgetCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
            Cache::forget(self::LOGOS_CACHE_KEY);
        } catch (Throwable) {
            // Ignore cache driver issues outside runtime
        }
    }

    /**
     * @return array{
     *     accent: string,
     *     accent_hover: string,
     *     accent_soft: string,
     *     accent_border: string,
     *     accent_fg: string,
     *     accent_rgb: string,
     *     committee_phone: string,
     *     committee_phone_wa: string,
     *     committee_email: string,
     *     socials: array<string, string>,
     * }
     */
    private static function resolveFromSettings(): array
    {
        try {
            $rawAccent = (string) Setting::get('branding.accent_color', self::DEFAULT_ACCENT);
            $phone = trim((string) Setting::get('contact.committee_phone', self::DEFAULT_PHONE));
            $email = trim((string) Setting::get('contact.committee_email', self::DEFAULT_EMAIL));
            $socials = array_filter([
                'facebook' => trim((string) Setting::get('contact.social_facebook', '')),
                'instagram' => trim((string) Setting::get('contact.social_instagram', '')),
                'tiktok' => trim((string) Setting::get('contact.social_tiktok', '')),
                'youtube' => trim((string) Setting::get('contact.social_youtube', '')),
                'x' => trim((string) Setting::get('contact.social_x', '')),
            ], static fn (string $url): bool => $url !== '');
        } catch (Throwable) {
            $rawAccent = self::DEFAULT_ACCENT;
            $phone = self::DEFAULT_PHONE;
            $email = self::DEFAULT_EMAIL;
            $socials = [];
        }

        return self::buildPalette(
            self::normalizeHex($rawAccent),
            $phone !== '' ? $phone : self::DEFAULT_PHONE,
            $email !== '' ? $email : self::DEFAULT_EMAIL,
            $socials,
        );
    }

    /**
     * @param  array<string, string>  $socials
     * @return array{
     *     accent: string,
     *     accent_hover: string,
     *     accent_soft: string,
     *     accent_border: string,
     *     accent_fg: string,
     *     accent_rgb: string,
     *     committee_phone: string,
     *     committee_phone_wa: string,
     *     committee_email: string,
     *     socials: array<string, string>,
     * }
     */
    private static function buildPalette(string $hex, string $phone, string $email, array $socials = []): array
    {
        [$r, $g, $b] = self::hexToRgb($hex);

        $hoverR = max(0, (int) round($r * 0.86));
        $hoverG = max(0, (int) round($g * 0.86));
        $hoverB = max(0, (int) round($b * 0.86));
        $accentHover = sprintf('#%02X%02X%02X', $hoverR, $hoverG, $hoverB);

        $luminance = self::relativeLuminance($r, $g, $b);
        $accentFg = $luminance > 0.36 ? '#111113' : '#FFFFFF';

        $rgbString = sprintf('%d, %d, %d', $r, $g, $b);

        return [
            'accent' => $hex,
            'accent_hover' => $accentHover,
            'accent_soft' => sprintf('rgba(%s, 0.11)', $rgbString),
            'accent_border' => sprintf('rgba(%s, 0.28)', $rgbString),
            'accent_fg' => $accentFg,
            'accent_rgb' => $rgbString,
            'committee_phone' => $phone,
            'committee_phone_wa' => self::formatWhatsAppNumber($phone),
            'committee_email' => $email,
            'socials' => $socials,
        ];
    }

    private static function normalizeHex(string $value): string
    {
        $trimmed = strtoupper(trim($value));

        if (preg_match('/^#[0-9A-F]{6}$/', $trimmed) === 1) {
            return $trimmed;
        }

        if (preg_match('/^#[0-9A-F]{3}$/', $trimmed) === 1) {
            return sprintf(
                '#%s%s%s%s%s%s',
                $trimmed[1],
                $trimmed[1],
                $trimmed[2],
                $trimmed[2],
                $trimmed[3],
                $trimmed[3],
            );
        }

        return self::DEFAULT_ACCENT;
    }

    /**
     * @return array{int, int, int}
     */
    private static function hexToRgb(string $hex): array
    {
        return [
            (int) hexdec(substr($hex, 1, 2)),
            (int) hexdec(substr($hex, 3, 2)),
            (int) hexdec(substr($hex, 5, 2)),
        ];
    }

    private static function relativeLuminance(int $r, int $g, int $b): float
    {
        $toLinear = static function (int $channel): float {
            $srgb = $channel / 255;

            return $srgb <= 0.03928
                ? $srgb / 12.92
                : (($srgb + 0.055) / 1.055) ** 2.4;
        };

        return (0.2126 * $toLinear($r))
            + (0.7152 * $toLinear($g))
            + (0.0722 * $toLinear($b));
    }

    private static function formatWhatsAppNumber(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '6281234567890';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
