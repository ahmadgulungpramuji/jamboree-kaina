@props([
    'title' => null,
    'description' => 'Basketball Jamboree Kaina Indonesia 2027 — Turnamen bola basket antar sekolah di GOR Darma Ayu, Kabupaten Indramayu.',
    'useLivewire' => true,
    'bodyClass' => '',
])
@php
    $theme = $branding ?? \App\Support\BrandingTheme::current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#f7f7f5" data-dynamic-theme>
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0b0b0d">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title ?? config('app.name') }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ \App\Support\BrandingTheme::faviconUrl() }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ \App\Support\BrandingTheme::appleTouchIconUrl() }}">
    <meta property="og:image" content="{{ \App\Support\BrandingTheme::primaryLogoUrl() ?? asset('images/brand/favicon-192.png') }}">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('kaina_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = saved === 'dark' || (!saved && prefersDark);
                if (isDark) {
                    document.documentElement.classList.add('dark');
                    document.documentElement.style.colorScheme = 'dark';
                } else {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.style.colorScheme = 'light';
                }
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --accent: {{ $theme['accent'] }};
            --accent-hover: {{ $theme['accent_hover'] }};
            --accent-soft: {{ $theme['accent_soft'] }};
            --accent-border: {{ $theme['accent_border'] }};
            --accent-fg: {{ $theme['accent_fg'] }};
            --accent-rgb: {{ $theme['accent_rgb'] }};
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($useLivewire)
        @livewireStyles
    @endif
</head>
<body class="min-h-full bg-canvas text-ink antialiased font-sans selection:bg-accent selection:text-accent-fg {{ $bodyClass }}">
    {{ $slot }}

    <x-ui.toast-stack />

    @if ($useLivewire)
        @livewireScripts
    @endif
</body>
</html>
