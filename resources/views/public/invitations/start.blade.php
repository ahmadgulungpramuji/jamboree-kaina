<x-layouts.app :use-livewire="false" :title="'Konfirmasi Undangan — ' . $school->name . ' | ' . $tournament->name">
@php
    $theme = $branding ?? \App\Support\BrandingTheme::current();
    $loiDeadline = $tournament->loi_deadline;
    $canClaim = $evaluation['can_claim'] ?? false;
@endphp

<div class="min-h-dvh flex flex-col">
    <header class="sticky top-0 z-40 glass-chrome border-b border-line pt-[env(safe-area-inset-top,0px)]">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="pressable inline-flex items-center min-w-0 rounded-xl">
                <x-ui.brand-mark title="Portal Undangan Resmi" :subtitle="$tournament->name" />
            </a>
            <x-ui.theme-toggle />
        </div>
    </header>

    <main class="flex-1 mx-auto max-w-3xl w-full px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-5">
        <section class="surface-card rounded-[24px] p-6 sm:p-9 space-y-6">
            <div class="space-y-2">
                <x-ui.badge tone="accent" :dot="true">Undangan Jalur Prestasi</x-ui.badge>
                <h1 class="display-heading text-2xl sm:text-3xl font-extrabold text-ink">Konfirmasi Keikutsertaan</h1>
                <p class="text-sm text-ink-muted leading-relaxed">
                    Pastikan data sekolah berikut sudah benar sebelum menghubungkan akun Anda ke portal pendaftar.
                </p>
            </div>

            <div class="rounded-2xl border border-line bg-surface-muted/60 p-5 space-y-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-ink-subtle block">Sekolah yang Diundang</span>
                    <p class="text-lg font-extrabold text-ink">{{ $school->name }}</p>
                    @if ($school->city)
                        <p class="text-sm text-ink-muted">{{ $school->city }}</p>
                    @endif
                </div>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-line text-sm">
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-subtle">Akun Anda</dt>
                        <dd class="font-semibold text-ink break-all">{{ auth()->user()?->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-subtle">Batas Konfirmasi (LOI)</dt>
                        <dd class="font-semibold text-ink tabular-nums">
                            {{ $loiDeadline?->translatedFormat('d F Y') ?? '14 Desember 2026' }}
                        </dd>
                    </div>
                </dl>
            </div>

            @if ($errors->any())
                <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-700 dark:text-rose-300" role="alert">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($canClaim)
                <div class="rounded-xl border border-accent-border bg-accent-soft p-4 text-xs sm:text-sm text-ink-muted">
                    Dengan melanjutkan, akun ini akan terhubung ke <strong class="text-ink">{{ $school->name }}</strong>.
                    Anda hanya dapat memakai satu akun untuk satu sekolah.
                </div>

                <form method="POST" action="{{ route('invitations.claim', ['token' => $invitation->token]) }}">
                    @csrf
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <button type="submit" class="btn-primary text-sm px-5 flex-1 sm:flex-none">
                            Hubungkan Akun &amp; Lanjut ke LOI
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </button>
                        <a href="{{ route('invitations.show', ['token' => $invitation->token]) }}" class="btn-secondary text-sm px-4 text-center">
                            Lihat Surat Undangan
                        </a>
                    </div>
                </form>
            @else
                <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 space-y-2" role="alert">
                    <p class="text-sm font-semibold text-ink">Undangan belum dapat dihubungkan ke akun ini</p>
                    <p class="text-xs sm:text-sm text-ink-muted">{{ $evaluation['reason'] ?? 'Undangan ini tidak dapat diklaim saat ini.' }}</p>
                </div>

                <div class="flex flex-col sm:flex-row gap-2.5">
                    <a href="https://wa.me/{{ $theme['committee_phone_wa'] }}" target="_blank" rel="noopener noreferrer" class="btn-primary text-sm px-5 text-center">
                        Hubungi Panitia via WhatsApp
                    </a>
                    <a href="{{ route('invitations.show', ['token' => $invitation->token]) }}" class="btn-secondary text-sm px-4 text-center">
                        Kembali ke Surat Undangan
                    </a>
                </div>
            @endif
        </section>
    </main>

    <footer class="border-t border-line bg-surface py-6 text-center text-xs text-ink-muted pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))]">
        <div class="mb-4 flex justify-center">
            <x-ui.brand-logos size="sm" tone="muted" />
        </div>
        &copy; {{ date('Y') }} Basketball Jamboree Kaina Indonesia. Seluruh hak cipta dilindungi.
    </footer>
</div>
</x-layouts.app>
