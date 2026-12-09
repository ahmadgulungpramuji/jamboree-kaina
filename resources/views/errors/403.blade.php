@php
    $isAdminArea = \App\Support\RedirectPathGuard::isAdminUrl(request()->fullUrl(), request()->getHost());
    $rawMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $message = $rawMessage !== ''
        ? $rawMessage
        : 'Anda tidak memiliki izin untuk membuka halaman ini secara langsung.';
@endphp
<x-layouts.app :use-livewire="false" title="403 — Akses Ditolak">
<div class="min-h-dvh flex flex-col">
    <header class="sticky top-0 z-40 glass-chrome border-b border-line pt-[env(safe-area-inset-top,0px)]">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            @if ($isAdminArea)
                <div class="inline-flex items-center min-w-0">
                    <x-ui.brand-mark subtitle="Pusat Komando Panitia" />
                </div>
            @else
                <a href="{{ route('home') }}" class="pressable inline-flex items-center min-w-0 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                    <x-ui.brand-mark title="Basketball Jamboree" subtitle="Kaina Indonesia 2027" />
                </a>
            @endif

            <x-ui.theme-toggle />
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 sm:px-6 py-12">
        <div class="w-full max-w-lg">
            <div class="surface-card rounded-[24px] p-6 sm:p-8 space-y-6 {{ $isAdminArea ? 'border-t-[3px] border-t-accent' : '' }}">
                <div class="flex items-center justify-between gap-3">
                    <x-ui.badge tone="danger" :dot="true">403 &middot; Access Denied</x-ui.badge>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/25">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                    </span>
                </div>

                <div class="space-y-2">
                    <h1 class="section-heading text-2xl sm:text-3xl font-extrabold text-ink">Akses Ditolak</h1>
                    <p class="text-sm text-ink-muted leading-relaxed">
                        {{ $message }}
                    </p>
                </div>

                @if ($isAdminArea)
                    <div class="flex flex-col sm:flex-row gap-3 pt-1">
                        <a href="{{ route('filament.admin.welcome') }}" class="btn-primary flex-1 text-sm">
                            Ke Beranda Panitia
                        </a>
                        <a href="{{ route('filament.admin.auth.login') }}" class="btn-secondary flex-1 text-sm">
                            Masuk ke Panel Admin
                        </a>
                    </div>
                @else
                    <div class="flex flex-col sm:flex-row gap-3 pt-1">
                        <a href="{{ route('home') }}" class="btn-primary flex-1 text-sm">
                            Kembali ke Beranda
                        </a>
                        <a href="{{ route('login') }}" class="btn-secondary flex-1 text-sm">
                            Masuk Portal Sekolah
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </main>

    <footer class="border-t border-line bg-surface py-6 pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))]">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-ink-muted">
            <p>&copy; {{ date('Y') }} Basketball Jamboree Kaina Indonesia.</p>
            <x-ui.brand-logos size="sm" tone="muted" />
            <p class="font-medium text-ink-subtle">{{ $isAdminArea ? 'Panel Internal' : 'Portal Resmi Turnamen' }}</p>
        </div>
    </footer>
</div>
</x-layouts.app>
