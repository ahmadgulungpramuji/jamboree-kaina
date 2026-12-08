@props([
    'title' => 'Belum ada data',
    'description' => null,
])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-line-strong bg-surface-muted/50 px-6 py-10 text-center']) }}>
    <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-2xl bg-surface border border-line text-ink-subtle">
        @if (isset($icon))
            {{ $icon }}
        @else
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
            </svg>
        @endif
    </div>
    <h3 class="text-sm font-bold text-ink">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 text-xs sm:text-sm text-ink-muted max-w-md mx-auto">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
