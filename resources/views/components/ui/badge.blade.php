@props([
    'tone' => 'neutral',
    'dot' => false,
])
@php
    $classes = match ($tone) {
        'accent' => 'bg-accent-soft text-accent border-accent-border',
        'success' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
        'warning' => 'bg-amber-500/12 text-amber-800 dark:text-amber-300 border-amber-500/25',
        'danger' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-500/25',
        'info' => 'bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-500/25',
        default => 'bg-surface-muted text-ink-muted border-line',
    };

    $dotColor = match ($tone) {
        'accent' => 'bg-accent',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
        'info' => 'bg-sky-500',
        default => 'bg-ink-subtle',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold leading-5 {$classes}"]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotColor }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
