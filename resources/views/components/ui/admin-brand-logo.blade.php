@php
    $accent = \App\Support\BrandingTheme::accentHex();
    $logoUrl = \App\Support\BrandingTheme::logoUrl();
@endphp
<div class="inline-flex items-center gap-2.5">
    @if ($logoUrl)
        <img src="{{ $logoUrl }}" alt="Logo Turnamen" class="h-8 w-8 rounded-lg object-contain shrink-0" />
    @else
        <span
            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-white shrink-0"
            style="background-color: {{ $accent }};"
        >
            <svg class="w-4 h-4" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                <circle cx="18" cy="18" r="10.5" stroke="currentColor" stroke-width="2" stroke-opacity="0.96"/>
                <path d="M18 7.5V28.5M7.5 18H28.5M10.8 10.6C14.2 13.8 14.2 22.2 10.8 25.4M25.2 10.6C21.8 13.8 21.8 22.2 25.2 25.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-opacity="0.9"/>
            </svg>
        </span>
    @endif
    <span class="text-sm font-bold tracking-tight text-gray-950 dark:text-white leading-none">
        Kaina Jamboree 2027
    </span>
</div>
