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
@endphp
<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 sm:gap-3 min-w-0 max-w-full']) }}>
    <span class="{{ $boxSize }} bg-accent text-accent-fg inline-flex items-center justify-center shrink-0 shadow-xs">
        <svg class="w-5 h-5" viewBox="0 0 36 36" fill="none" aria-hidden="true">
            <circle cx="18" cy="18" r="10.5" stroke="currentColor" stroke-width="1.85" stroke-opacity="0.96"/>
            <path d="M18 7.5V28.5M7.5 18H28.5M10.8 10.6C14.2 13.8 14.2 22.2 10.8 25.4M25.2 10.6C21.8 13.8 21.8 22.2 25.2 25.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-opacity="0.9"/>
        </svg>
    </span>
    @if ($showText)
        <span class="min-w-0 text-left">
            <span class="block text-sm font-bold tracking-tight text-ink leading-tight truncate">{{ $title }}</span>
            <span class="block text-[11px] font-medium text-ink-muted leading-tight truncate">{{ $subtitle }}</span>
        </span>
    @endif
</div>
