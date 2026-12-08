<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

final class RedirectPathGuard
{
    /**
     * Resolve an intended URL from session only if it stays within the admin panel prefix
     * and does not point back to the admin welcome or login page.
     */
    public static function pullAdminIntendedUrl(Request $request, string $fallbackUrl): string
    {
        $intended = $request->session()->pull('url.intended');

        if (
            is_string($intended)
            && self::isAdminUrl($intended, $request->getHost())
            && ! self::isAdminWelcomeOrLoginUrl($intended)
        ) {
            return $intended;
        }

        return $fallbackUrl;
    }

    /**
     * Resolve an intended URL from session only if it does not target the admin panel.
     */
    public static function pullPortalIntendedUrl(Request $request, string $fallbackUrl): string
    {
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || $intended === '') {
            return $fallbackUrl;
        }

        if (! self::isSameHost($intended, $request->getHost())) {
            return $fallbackUrl;
        }

        if (self::isAdminUrl($intended, $request->getHost())) {
            return $fallbackUrl;
        }

        return $intended;
    }

    public static function adminUrl(): string
    {
        return url('/'.self::adminPath());
    }

    public static function adminDashboardUrl(): string
    {
        return url('/'.self::adminPath().'/dashboard');
    }

    public static function adminPath(): string
    {
        return trim((string) config('app.admin.path', 'admin-jambore'), '/');
    }

    private static function isAdminWelcomeOrLoginUrl(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path)) {
            return false;
        }

        $normalizedPath = rtrim('/'.ltrim($path, '/'), '/');
        $adminPrefix = '/'.self::adminPath();

        return $normalizedPath === $adminPrefix || $normalizedPath === $adminPrefix.'/login';
    }

    public static function isAdminUrl(string $url, string $expectedHost): bool
    {
        if (! self::isSameHost($url, $expectedHost)) {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path)) {
            return false;
        }

        $normalizedPath = '/'.ltrim($path, '/');
        $adminPrefix = '/'.self::adminPath();

        return $normalizedPath === $adminPrefix || str_starts_with($normalizedPath, $adminPrefix.'/');
    }

    private static function isSameHost(string $url, string $expectedHost): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return true;
        }

        return strcasecmp($host, $expectedHost) === 0;
    }
}
