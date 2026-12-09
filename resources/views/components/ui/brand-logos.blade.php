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

    $variant = match ($size) {
        'sm' => ['primary' => 'h-7', 'other' => 'h-6', 'pad' => 'p-1', 'rounded' => 'rounded-lg', 'label' => 'text-[10px]'],
        'lg' => ['primary' => 'h-12 sm:h-16', 'other' => 'h-9 sm:h-11', 'pad' => 'p-1.5 sm:p-2', 'rounded' => 'rounded-2xl', 'label' => 'text-xs'],
        'xl' => ['primary' => 'h-16 sm:h-20', 'other' => 'h-11 sm:h-14', 'pad' => 'p-2 sm:p-2.5', 'rounded' => 'rounded-2xl', 'label' => 'text-xs'],
        default => ['primary' => 'h-10', 'other' => 'h-8', 'pad' => 'p-1.5', 'rounded' => 'rounded-xl', 'label' => 'text-[11px]'],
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
                        class="{{ $logo->is_primary ? $variant['primary'] : $variant['other'] }} w-auto max-w-none object-contain"
                        loading="lazy"
                    />
                </span>
                @if ($showLabels)
                    <span class="{{ $variant['label'] }} font-semibold tracking-tight text-ink-muted leading-tight">{{ $logo->name }}</span>
                @endif
            </span>
            @if (! $loop->last && $layout === 'inline')
                <span class="self-stretch w-px bg-line" aria-hidden="true"></span>
            @endif
        @endforeach
    </div>
@endif
