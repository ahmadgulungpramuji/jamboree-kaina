@props([
    'size' => 'md',
    'layout' => 'inline',
    'max' => null,
    'showLabels' => false,
    'tone' => 'auto',
])
@php
    $logos = \App\Support\BrandingTheme::logos();

    if ($max !== null && $max > 0) {
        $logos = $logos->take($max);
    }

    // Heights are applied inline so the rendered size never depends on
    // whether a given CSS bundle (portal vs Filament admin) was compiled
    // with these utility classes.
    $variant = match ($size) {
        'xs' => ['primary' => '20px', 'other' => '16px', 'pad' => 'p-1', 'rounded' => 'rounded-lg', 'label' => 'text-[10px]'],
        'sm' => ['primary' => '28px', 'other' => '24px', 'pad' => 'p-1', 'rounded' => 'rounded-lg', 'label' => 'text-[10px]'],
        'lg' => ['primary' => 'clamp(3rem, 2.5rem + 2vw, 4rem)', 'other' => 'clamp(2.25rem, 2rem + 1.5vw, 2.75rem)', 'pad' => 'p-1.5 sm:p-2', 'rounded' => 'rounded-2xl', 'label' => 'text-xs'],
        'xl' => ['primary' => '64px', 'other' => '44px', 'pad' => 'p-2 sm:p-2.5', 'rounded' => 'rounded-2xl', 'label' => 'text-xs'],
        '2xl' => ['primary' => 'clamp(4.5rem, 4rem + 2vw, 5.5rem)', 'other' => 'clamp(3rem, 2.75rem + 1.5vw, 3.75rem)', 'pad' => 'p-2 sm:p-2.5', 'rounded' => 'rounded-2xl', 'label' => 'text-sm'],
        default => ['primary' => '40px', 'other' => '32px', 'pad' => 'p-1.5', 'rounded' => 'rounded-xl', 'label' => 'text-[11px]'],
    };

    $containerClass = $layout === 'stacked'
        ? 'inline-flex flex-col items-start gap-3'
        : 'inline-flex items-end gap-3 sm:gap-4';
@endphp
@if ($logos->isNotEmpty())
    <div {{ $attributes->merge(['class' => $containerClass . ($tone === 'muted' ? ' opacity-80' : '')]) }} role="group" aria-label="Logo penyelenggara dan pendukung">
        @foreach ($logos as $logo)
            <span class="inline-flex flex-col items-start gap-1.5">
                <span class="inline-flex items-center justify-center bg-white ring-1 ring-black/5 {{ $variant['rounded'] }} {{ $variant['pad'] }} shadow-xs">
                    <img
                        src="{{ $logo->url }}"
                        alt="{{ $logo->alt_text }}"
                        style="height: {{ $logo->is_primary ? $variant['primary'] : $variant['other'] }}; width: auto;"
                        class="w-auto max-w-none object-contain"
                        loading="lazy"
                    />
                </span>
                @if ($showLabels)
                    <span class="{{ $variant['label'] }} font-semibold tracking-tight text-gray-500 dark:text-gray-400 leading-tight">{{ $logo->name }}</span>
                @endif
            </span>
            @if (! $loop->last && $layout === 'inline')
                <span style="align-self: stretch; width: 1px;" class="bg-black/10 dark:bg-white/15" aria-hidden="true"></span>
            @endif
        @endforeach
    </div>
@endif
