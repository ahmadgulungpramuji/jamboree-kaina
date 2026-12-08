@props([
    'name',
    'title' => '',
    'subtitle' => null,
    'maxWidth' => 'max-w-xl',
])
<div
    x-data="{
        open: false,
        init() {
            window.addEventListener('open-sheet', (e) => {
                if (e.detail === '{{ $name }}' || e.detail?.name === '{{ $name }}') {
                    this.open = true;
                }
            });
            window.addEventListener('close-sheet', (e) => {
                if (!e.detail || e.detail === '{{ $name }}' || e.detail?.name === '{{ $name }}') {
                    this.open = false;
                }
            });
        }
    }"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="sheet-title-{{ $name }}"
>
    {{-- Scrim --}}
    <div
        x-show="open"
        x-transition:enter="sheet-backdrop ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="sheet-backdrop ease-out duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="open = false"
        class="fixed inset-0 bg-black/50 backdrop-blur-[2px]"
        aria-hidden="true"
    ></div>

    {{-- Panel (Bottom sheet on mobile, centered dialog on sm+) --}}
    <div
        x-show="open"
        x-transition:enter="sheet-panel"
        x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="sheet-panel"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
        @click.stop
        class="relative z-10 w-full {{ $maxWidth }} max-h-[90dvh] overflow-y-auto rounded-t-[24px] sm:rounded-[20px] bg-surface border border-line-strong pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] sm:pb-6"
    >
        {{-- Mobile Grabber Handle --}}
        <div class="sm:hidden flex justify-center pt-3 pb-1">
            <span class="h-1 w-10 rounded-full bg-line-strong" aria-hidden="true"></span>
        </div>

        <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-line bg-surface/95 backdrop-blur px-5 py-4 sm:px-6">
            <div>
                <h3 id="sheet-title-{{ $name }}" class="text-base sm:text-lg font-bold tracking-tight text-ink">{{ $title }}</h3>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-ink-muted">{{ $subtitle }}</p>
                @endif
            </div>
            <button
                type="button"
                @click="open = false"
                aria-label="Tutup panel"
                class="pressable inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-ink-muted hover:bg-surface-muted hover:text-ink"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="px-5 pt-5 sm:px-6">
            {{ $slot }}
        </div>
    </div>
</div>
