<x-layouts.app :use-livewire="false" :title="'Undangan Resmi — ' . $school->name . ' | ' . $tournament->name">
@php
    $theme = $branding ?? \App\Support\BrandingTheme::current();
    $loiDeadline = $tournament->loi_deadline;
    $rosterDeadline = $tournament->roster_deadline;
    $tmAt = $tournament->technical_meeting_at;
    $dateRange = ($tournament->starts_on && $tournament->ends_on)
        ? $tournament->starts_on->translatedFormat('d') . '–' . $tournament->ends_on->translatedFormat('d F Y')
        : '24–30 Jan 2027';
@endphp

<div class="min-h-dvh flex flex-col">
    {{-- Sticky Translucent Header --}}
    <header class="sticky top-0 z-40 glass-chrome border-b border-line pt-[env(safe-area-inset-top,0px)]">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="pressable inline-flex items-center min-w-0 rounded-xl">
                <x-ui.brand-mark title="Portal Undangan Resmi" :subtitle="$tournament->name" />
            </a>
            <div class="flex items-center gap-2">
                <x-ui.theme-toggle />
                <a href="{{ route('invitations.pdf', ['token' => $invitation->token]) }}" class="btn-secondary text-xs px-3.5">
                    <svg class="w-4 h-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span class="hidden sm:inline">Unduh Surat</span> PDF
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 mx-auto max-w-4xl w-full px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-6">
        {{-- Official Digital Invitation Card --}}
        <section class="surface-card rounded-[24px] p-6 sm:p-10 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-5 border-b border-line">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge tone="accent" :dot="true">Undangan Jalur Prestasi</x-ui.badge>
                    @if ($invitation->suggested_pot)
                        <x-ui.badge tone="warning">Prioritas {{ $invitation->suggested_pot->label() }}</x-ui.badge>
                    @endif
                </div>
                <span class="text-xs font-mono font-semibold text-ink-muted">
                    No: {{ $invitation->letter_number ?: '001/BJKI-IND/XI/2026' }}
                </span>
            </div>

            <div class="space-y-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-subtle">Kepada Kontingen Sekolah</p>
                <h1 class="display-heading text-3xl sm:text-4xl font-extrabold text-ink">
                    {{ $school->name }}
                </h1>
                @if ($school->city)
                    <p class="text-sm font-medium text-ink-muted">{{ $school->city }}</p>
                @endif
            </div>

            <p class="text-base text-ink-muted leading-relaxed max-w-2xl">
                Berdasarkan rekam jejak prestasi kompetitif tingkat regional dan provinsi, penyelenggara {{ $tournament->name }} mengundang sekolah Anda melalui jalur <strong class="text-ink font-semibold">Tim Unggulan (Seeded Team)</strong> untuk berpartisipasi pada turnamen antar pelajar tahun 2027.
            </p>

            @if ($school->achievement_notes)
                <div class="rounded-2xl border border-line bg-surface-muted/70 p-4 sm:p-5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-ink-subtle block mb-1">Catatan Prestasi Terverifikasi</span>
                    <p class="text-sm font-medium text-ink leading-relaxed">{{ $school->achievement_notes }}</p>
                </div>
            @endif

            {{-- LOI Deadline & Action Strip --}}
            <div class="rounded-2xl border border-accent-border bg-accent-soft p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="space-y-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-accent block">Batas Konfirmasi Awal (LOI)</span>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-ink">
                        {{ $loiDeadline?->translatedFormat('l, d F Y') ?? 'Senin, 14 Desember 2026' }}
                    </h2>
                    @if ($loiDeadline)
                        <p
                            class="text-xs font-semibold text-ink-muted tabular-nums"
                            data-countdown="{{ $loiDeadline->toIso8601String() }}"
                            data-countdown-expired="Batas waktu konfirmasi LOI telah lewat"
                        >
                            Menghitung sisa waktu...
                        </p>
                    @endif
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                    <a href="{{ route('invitations.pdf', ['token' => $invitation->token]) }}" class="btn-secondary text-xs sm:text-sm px-4">
                        Unduh PDF
                    </a>
                    <a href="{{ route('invitations.start', ['token' => $invitation->token]) }}" class="btn-primary text-xs sm:text-sm px-5">
                        Konfirmasi LOI
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>
        </section>

        {{-- Privilege Highlights (Clean Neutral Cards) --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="surface-card rounded-2xl p-5 space-y-2">
                <span class="text-xs font-bold tabular-nums text-accent">01</span>
                <h3 class="text-sm font-bold text-ink">Hak Pot Unggulan</h3>
                <p class="text-xs sm:text-sm text-ink-muted leading-relaxed">
                    Penempatan pada pot unggulan saat pengundian grup untuk menjaga keseimbangan bagan serta menghindari pertemuan dini antartim satu daerah.
                </p>
            </div>
            <div class="surface-card rounded-2xl p-5 space-y-2">
                <span class="text-xs font-bold tabular-nums text-accent">02</span>
                <h3 class="text-sm font-bold text-ink">Bundling &amp; Diskon Multi-Tim</h3>
                <p class="text-xs sm:text-sm text-ink-muted leading-relaxed">
                    Dukungan potongan biaya pendaftaran bagi sekolah yang mengirim lebih dari satu tim, disertai opsi hotel rekanan, shuttle, dan meal box.
                </p>
            </div>
            <div class="surface-card rounded-2xl p-5 space-y-2">
                <span class="text-xs font-bold tabular-nums text-accent">03</span>
                <h3 class="text-sm font-bold text-ink">Liaison Officer Khusus</h3>
                <p class="text-xs sm:text-sm text-ink-muted leading-relaxed">
                    Kontingen luar daerah didampingi petugas penghubung untuk membantu koordinasi jadwal, transportasi lokal, dan kebutuhan tim di lapangan.
                </p>
            </div>
        </section>

        {{-- Dynamic Tournament Timeline --}}
        <section class="surface-card rounded-[20px] p-6 sm:p-8 space-y-5">
            <h2 class="text-base sm:text-lg font-bold text-ink">Linimasa Kegiatan Turnamen</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="rounded-xl border border-line bg-surface-muted/60 p-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-accent">Batas LOI</span>
                    <p class="text-sm font-extrabold text-ink mt-1 tabular-nums">{{ $loiDeadline?->translatedFormat('d M Y') ?? '14 Des 2026' }}</p>
                    <p class="text-xs text-ink-muted mt-0.5">Konfirmasi kategori &amp; paket</p>
                </div>
                <div class="rounded-xl border border-line bg-surface-muted/60 p-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-accent">Batas Roster</span>
                    <p class="text-sm font-extrabold text-ink mt-1 tabular-nums">{{ $rosterDeadline?->translatedFormat('d M Y') ?? '10 Jan 2027' }}</p>
                    <p class="text-xs text-ink-muted mt-0.5">Input pemain &amp; berkas</p>
                </div>
                <div class="rounded-xl border border-line bg-surface-muted/60 p-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-accent">Technical Meeting</span>
                    <p class="text-sm font-extrabold text-ink mt-1 tabular-nums">{{ $tmAt?->translatedFormat('d M Y') ?? '22/23 Jan 2027' }}</p>
                    <p class="text-xs text-ink-muted mt-0.5">Drawing grup &amp; keabsahan</p>
                </div>
                <div class="rounded-xl border border-line bg-surface-muted/60 p-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-accent">Turnamen</span>
                    <p class="text-sm font-extrabold text-ink mt-1 tabular-nums">{{ $dateRange }}</p>
                    <p class="text-xs text-ink-muted mt-0.5">{{ $tournament->venue }}</p>
                </div>
            </div>
        </section>

        {{-- Dynamic Contact Prompt --}}
        <section class="text-center py-4 space-y-2">
            <p class="text-xs sm:text-sm text-ink-muted">
                Membutuhkan informasi akomodasi kontingen atau konfirmasi pengiriman beberapa tim?
            </p>
            <a
                href="https://wa.me/{{ $theme['committee_phone_wa'] }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-accent hover:underline"
            >
                Hubungi Koordinator via WhatsApp ({{ $theme['committee_phone'] }}) &rarr;
            </a>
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
