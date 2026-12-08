@props([
    'subtitle' => 'Kaina Indonesia 2027',
    'title' => 'Basketball Jamboree',
    'active' => null,
])
<header class="sticky top-0 z-40 glass-chrome border-b border-line pt-[env(safe-area-inset-top,0px)]">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
        <a href="{{ route('home') }}" class="pressable inline-flex items-center flex-1 min-w-0 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
            <x-ui.brand-mark :title="$title" :subtitle="$subtitle" />
        </a>

        <nav aria-label="Navigasi utama" class="flex items-center gap-2 sm:gap-3 shrink-0">
            <a
                href="{{ route('schedule.index') }}"
                class="hidden sm:inline-flex items-center min-h-[40px] px-3.5 rounded-xl text-sm font-semibold whitespace-nowrap pressable {{ $active === 'schedule' ? 'bg-surface-muted text-ink' : 'text-ink-muted hover:text-ink' }}"
            >
                Jadwal &amp; Klasemen
            </a>

            <x-ui.theme-toggle />

            @if (auth()->user()?->isRegistrant())
                <a href="{{ route('portal.dashboard') }}" class="btn-primary text-xs sm:text-sm px-3.5 sm:px-4 whitespace-nowrap">
                    Portal Pendaftar
                </a>
            @elseif (! auth()->check())
                <a href="{{ route('login') }}" class="btn-primary text-xs sm:text-sm px-3.5 sm:px-4 whitespace-nowrap">
                    Masuk Portal
                </a>
            @endif
        </nav>
    </div>
</header>
