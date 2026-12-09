<x-layouts.app :use-livewire="false" title="Panel Panitia — Basketball Jamboree Kaina Indonesia 2027">
@php
    $startsOn = $tournament?->starts_on;
    $endsOn = $tournament?->ends_on;
    $dateRangeText = ($startsOn && $endsOn)
        ? $startsOn->translatedFormat('d').'–'.$endsOn->translatedFormat('d F Y')
        : '24–30 Januari 2027';
    $venue = $tournament?->venue ?? 'GOR Darma Ayu, Kabupaten Indramayu';
    $tournamentName = $tournament?->name ?? 'Basketball Jamboree Kaina Indonesia 2027';

    $scopes = [
        [
            'title' => 'Verifikasi Tim & Berkas',
            'desc' => 'Tinjau daftar pemain, kelayakan kategori, dan dokumen keabsahan siswa di penyimpanan privat.',
            'icon' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
        ],
        [
            'title' => 'Keuangan & Aturan Dinamis',
            'desc' => 'Kelola biaya kategori, diskon multi-tim, simulasi tagihan, dan verifikasi bukti transfer.',
            'icon' => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z',
        ],
        [
            'title' => 'Undangan, Seeding & Jadwal',
            'desc' => 'Kirim surat undangan sekolah, susun grup pertandingan, dan perbarui skor lapangan.',
            'icon' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        ],
    ];
@endphp

<div class="min-h-dvh flex flex-col">
    {{-- Sticky Translucent Admin Console Header --}}
    <header class="sticky top-0 z-40 glass-chrome border-b border-line pt-[env(safe-area-inset-top,0px)]">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="inline-flex items-center min-w-0">
                <x-ui.brand-mark subtitle="Pusat Komando Panitia" />
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-muted">
                    <svg class="h-3.5 w-3.5 text-accent shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                    <span>Area Terbatas</span>
                </span>
                <x-ui.theme-toggle />
            </div>
        </div>
    </header>

    <main class="flex-1 flex items-center">
        <section class="w-full mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-10 sm:py-14 lg:py-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                {{-- Left: Editorial Command Overview --}}
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex flex-wrap items-center gap-2 text-xs font-semibold text-ink-muted">
                        <x-ui.badge tone="accent" :dot="true">Panel Operasional Panitia</x-ui.badge>
                        <span class="text-ink-subtle" aria-hidden="true">&middot;</span>
                        <span class="tabular-nums">{{ $dateRangeText }}</span>
                        <span class="text-ink-subtle" aria-hidden="true">&middot;</span>
                        <span>{{ $venue }}</span>
                    </div>

                    <div class="space-y-3">
                        <h1 class="display-heading text-3xl sm:text-4xl lg:text-[2.75rem] font-extrabold text-ink">
                            Pusat Komando Panitia
                        </h1>
                        <p class="text-base text-ink-muted max-w-xl leading-relaxed">
                            Ruang kerja internal panitia {{ $tournamentName }} untuk mengurus verifikasi tim, aturan biaya, faktur kontingen, dan jadwal pertandingan.
                        </p>
                    </div>

                    <div class="space-y-3 pt-1">
                        @foreach ($scopes as $scope)
                            <div class="surface-card rounded-2xl p-4 sm:p-5 flex items-start gap-4">
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-accent border border-accent-border">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $scope['icon'] }}" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-bold text-ink">{{ $scope['title'] }}</h2>
                                    <p class="mt-0.5 text-xs sm:text-sm text-ink-muted leading-relaxed">{{ $scope['desc'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <dl class="grid grid-cols-3 gap-4 pt-4 border-t border-line max-w-xl">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle">Akses Terbatas</dt>
                            <dd class="mt-1 text-sm font-bold text-ink">Super Admin &amp; Panitia</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle">Log Audit</dt>
                            <dd class="mt-1 text-sm font-bold text-ink">Tercatat otomatis</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle">Berkas Siswa</dt>
                            <dd class="mt-1 text-sm font-bold text-ink">Disk privat UU PDP</dd>
                        </div>
                    </dl>
                </div>

                {{-- Right: Admin Gate Card (mirrors Filament .fi-simple-main accent top border) --}}
                <div class="lg:col-span-5 lg:sticky lg:top-24">
                    <div class="surface-card rounded-[24px] border-t-[3px] border-t-accent p-6 sm:p-7 space-y-5">
                        @if ($adminUser === null)
                            <div class="space-y-2">
                                <x-ui.badge tone="neutral" :dot="true">Belum Masuk</x-ui.badge>
                                <h2 class="section-heading text-2xl font-extrabold text-ink">Masuk ke Ruang Kerja</h2>
                                <p class="text-sm text-ink-muted leading-relaxed">
                                    Gunakan akun Super Admin atau Panitia yang telah didaftarkan untuk membuka dasbor operasional.
                                </p>
                            </div>

                            <a href="{{ $loginUrl }}" class="btn-primary w-full text-sm">
                                Masuk ke Panel Admin
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                            </a>

                            <div class="pt-4 border-t border-line text-xs text-ink-muted leading-relaxed">
                                Setiap perubahan aturan biaya, verifikasi berkas, dan pengunduhan dokumen siswa tercatat di log audit sistem.
                            </div>
                        @else
                            <div class="space-y-2">
                                <x-ui.badge tone="success" :dot="true">Sesi Aktif</x-ui.badge>
                                <h2 class="section-heading text-2xl font-extrabold text-ink">Anda Sudah Masuk</h2>
                                <p class="text-sm text-ink-muted leading-relaxed">
                                    Sesi panitia masih aktif di perangkat ini. Lanjutkan ke dasbor atau keluar untuk berganti akun.
                                </p>
                            </div>

                            <div class="rounded-2xl bg-surface-muted border border-line p-4 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-ink truncate">{{ $adminUser->name }}</p>
                                    <p class="text-xs text-ink-muted truncate">{{ $adminUser->email }}</p>
                                </div>
                                <x-ui.badge tone="accent" class="shrink-0">{{ $adminRoleLabel }}</x-ui.badge>
                            </div>

                            <div class="space-y-2.5">
                                <a href="{{ $dashboardUrl }}" class="btn-primary w-full text-sm">
                                    Lanjut ke Dashboard
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>

                                <form method="POST" action="{{ $logoutUrl }}">
                                    @csrf
                                    <button type="submit" class="btn-secondary w-full text-sm">
                                        Keluar &amp; Ganti Akun
                                    </button>
                                </form>
                            </div>

                            <div class="pt-4 border-t border-line text-xs text-ink-muted leading-relaxed">
                                Tutup sesi setelah selesai bertugas agar akses berkas privat peserta tetap terlindungi.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-line bg-surface py-6 pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))]">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-ink-muted">
            <p>&copy; {{ date('Y') }} Basketball Jamboree Kaina Indonesia.</p>
            <x-ui.brand-logos size="sm" tone="muted" />
            <p class="font-medium text-ink-subtle">Panel Internal Panitia</p>
        </div>
    </footer>
</div>
</x-layouts.app>
