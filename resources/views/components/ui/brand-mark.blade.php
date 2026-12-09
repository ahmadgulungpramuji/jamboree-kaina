@props([
    'size' => 'md',
    'showText' => true,
    'subtitle' => 'Kaina Indonesia 2027',
    'title' => 'Basketball Jamboree',
])
@php
    $boxSize = match ($size) {
        'sm' => 'h-8 w-8 rounded-[10px]',
        'lg' => 'h-11 w-11 rounded-[13px]',
        default => 'h-9 w-9 rounded-[11px]',
    };

    $logoUrl = \App\Support\BrandingTheme::primaryLogoUrl() ?? asset('images/brand/favicon-192.png');
@endphp
<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 sm:gap-3 min-w-0 max-w-full']) }}>
    <span class="{{ $boxSize }} bg-white ring-1 ring-black/5 inline-flex items-center justify-center shrink-0 shadow-xs overflow-hidden">
        <img src="{{ $logoUrl }}" alt="Logo Kaina Indonesia" class="h-full w-full object-contain p-[3px]" />
    </span>
    @if ($showText)
        <span class="min-w-0 text-left">
            <span class="block text-sm font-bold tracking-tight text-ink leading-tight truncate">{{ $title }}</span>
            <span class="block text-[11px] font-medium text-ink-muted leading-tight truncate">{{ $subtitle }}</span>
        </span>
    @endif
</div>
