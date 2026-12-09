<x-layouts.app :use-livewire="false" :title="($tournament?->name ?? 'Basketball Jamboree Kaina Indonesia 2027') . ' — Portal Resmi'">
@php
    $theme = $branding ?? \App\Support\BrandingTheme::current();
    $loiDeadline = $tournament?->loi_deadline;
    $rosterDeadline = $tournament?->roster_deadline;
    $tmDate = $tournament?->technical_meeting_at;
    $startsOn = $tournament?->starts_on;
    $endsOn = $tournament?->ends_on;
    $venue = $tournament?->venue ?? 'GOR Darma Ayu, Kabupaten Indramayu';

    $nextLabel = 'Batas Konfirmasi LOI';
    $nextIso = $loiDeadline?->toIso8601String();
    if ($loiDeadline && $loiDeadline->isPast() && $rosterDeadline && $rosterDeadline->isFuture()) {
        $nextLabel = 'Batas Pengumpulan Roster';
        $nextIso = $rosterDeadline->toIso8601String();
    } elseif ($rosterDeadline && $rosterDeadline->isPast() && $startsOn && $startsOn->isFuture()) {
        $nextLabel = 'Tip-off Turnamen';
        $nextIso = $startsOn->toIso8601String();
    }

    $dateRangeText = ($startsOn && $endsOn)
        ? $startsOn->translatedFormat('d') . '–' . $endsOn->translatedFormat('d F Y')
        : '24–30 Januari 2027';

    $timeline = [
        [
            'step' => '01',
            'label' => 'Batas Akhir LOI',
            'date' => $loiDeadline?->translatedFormat('d M Y') ?? '14 Des 2026',
            'desc' => 'Pemilihan kategori tim & paket kontingen.',
            'done' => $loiDeadline ? $loiDeadline->isPast() : false,
        ],
        [
            'step' => '02',
            'label' => 'Batas Akhir Roster',
            'date' => $rosterDeadline?->translatedFormat('d M Y') ?? '10 Jan 2027',
            'desc' => 'Pengisian data pemain, ofisial & berkas.',
            'done' => $rosterDeadline ? $rosterDeadline->isPast() : false,
        ],
        [
            'step' => '03',
            'label' => 'Technical Meeting',
            'date' => $tmDate?->translatedFormat('d M Y') ?? '22–23 Jan 2027',
            'desc' => 'Undian grup, verifikasi akhir & jadwal.',
            'done' => $tmDate ? $tmDate->isPast() : false,
        ],
        [
            'step' => '04',
            'label' => 'Pelaksanaan Turnamen',
            'date' => $dateRangeText,
            'desc' => $venue,
            'done' => $endsOn ? $endsOn->isPast() : false,
        ],
    ];
@endphp

<div class="min-h-dvh flex flex-col">
    <x-ui.navbar active="home" />

    <main class="flex-1">
        {{-- Editorial Hero + Interactive Tournament Hub --}}
        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-10 pb-14 lg:pt-16 lg:pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                {{-- Left: Editorial Statement & Primary Actions --}}
                <div class="lg:col-span-7 space-y-6 lg:pt-4">
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-4 sm:gap-x-8">
                        <div class="space-y-1">
                            <p class="text-base sm:text-lg font-bold text-ink tabular-nums">{{ $dateRangeText }}</p>
                            <p class="text-sm text-ink-muted">{{ $venue }}</p>
                        </div>

                        <span class="hidden sm:block h-12 w-px bg-line" aria-hidden="true"></span>

                        <x-ui.brand-logos size="2xl" show-labels class="brand-logo-enter" />
                    </div>

                    <h1 class="display-heading text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold text-ink">
                        Basketball Jamboree <span class="text-accent">Kaina Indonesia</span> 2027
                    </h1>

                    <p class="text-base sm:text-lg text-ink-muted max-w-2xl leading-relaxed">
                        Portal resmi pendaftaran turnamen bola basket antar sekolah tingkat SD, SMP, dan SMA putra &amp; putri. Kelola LOI, susunan roster, berkas keabsahan, hingga jadwal pertandingan dalam satu alur ringkas.
                    </p>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
                        <a href="{{ auth()->user()?->isRegistrant() ? route('portal.dashboard') : route('login') }}" class="btn-primary px-6 py-3 text-sm">
                            {{ auth()->user()?->isRegistrant() ? 'Buka Portal Pendaftar' : 'Masuk Portal Sekolah' }}
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </a>

                        <a href="{{ route('schedule.index') }}" class="btn-secondary px-6 py-3 text-sm">
                            Lihat Jadwal &amp; Klasemen
                        </a>
                    </div>

                    {{-- Key Facts Strip --}}
                    <dl class="grid grid-cols-3 gap-4 pt-6 border-t border-line max-w-xl">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle">Kategori</dt>
                            <dd class="mt-1 text-xl sm:text-2xl font-extrabold text-ink tabular-nums">6</dd>
                            <dd class="text-xs text-ink-muted">SD, SMP, SMA Pa/Pi</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle">Roster Tim</dt>
                            <dd class="mt-1 text-xl sm:text-2xl font-extrabold text-ink tabular-nums">12 + 3</dd>
                            <dd class="text-xs text-ink-muted">Pemain &amp; ofisial</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle">Pendaftaran</dt>
                            <dd class="mt-1 text-xl sm:text-2xl font-extrabold text-ink">
                                {{ $tournament?->registration_mode?->label() ?? 'Terbuka & Undangan' }}
                            </dd>
                            <dd class="text-xs text-ink-muted">Berbasis sekolah</dd>
                        </div>
                    </dl>
                </div>

                {{-- Right: Interactive Tournament Hub Card --}}
                <div class="lg:col-span-5">
                    <div class="surface-card rounded-[20px] p-5 sm:p-6 space-y-5">
                        {{-- Countdown Strip --}}
                        <div class="rounded-2xl bg-surface-muted border border-line p-4 flex items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle block">{{ $nextLabel }}</span>
                                @if ($nextIso)
                                    <p
                                        class="mt-1 text-base sm:text-lg font-bold text-ink tabular-nums"
                                        data-countdown="{{ $nextIso }}"
                                        data-countdown-expired="Tahap pendaftaran telah ditutup"
                                    >
                                        Menghitung mundur...
                                    </p>
                                @else
                                    <p class="mt-1 text-base font-bold text-ink tabular-nums">14 Desember 2026</p>
                                @endif
                            </div>
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-accent border border-accent-border">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                        </div>

                        {{-- Interactive Category Level Switcher --}}
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <h2 class="text-sm font-bold text-ink">Kuota &amp; Kategori Pertandingan</h2>
                                <span class="text-[11px] font-medium text-ink-subtle">Pilih jenjang</span>
                            </div>

                            @if (! empty($levels))
                                <div class="grid grid-cols-3 gap-1.5 rounded-xl bg-surface-muted p-1 border border-line" role="tablist" aria-label="Filter jenjang sekolah">
                                    @foreach ($levels as $idx => $lvl)
                                        <button
                                            type="button"
                                            role="tab"
                                            data-tab-group="home-levels"
                                            data-tab-trigger="{{ $lvl['key'] }}"
                                            data-active="{{ $idx === 0 ? 'true' : 'false' }}"
                                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                                            class="pressable min-h-[40px] rounded-lg text-xs font-bold transition data-[active=true]:bg-surface data-[active=true]:text-ink data-[active=true]:shadow-xs text-ink-muted"
                                        >
                                            {{ $lvl['label'] }}
                                        </button>
                                    @endforeach
                                </div>

                                <div class="mt-3 space-y-2.5">
                                    @foreach ($levels as $idx => $lvl)
                                        <div
                                            data-tab-group="home-levels"
                                            data-tab-panel="{{ $lvl['key'] }}"
                                            class="{{ $idx === 0 ? '' : 'hidden' }} space-y-2.5"
                                        >
                                            @forelse ($lvl['categories'] as $cat)
                                                @php
                                                    $registered = (int) ($cat->teams_count ?? 0);
                                                    $quota = max(1, (int) $cat->quota);
                                                    $fillPct = min(100, (int) round(($registered / $quota) * 100));
                                                @endphp
                                                <div class="rounded-2xl border border-line bg-canvas/70 p-4">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div>
                                                            <h3 class="text-sm font-bold text-ink">{{ $cat->display_name }}</h3>
                                                            <p class="text-xs text-ink-muted mt-0.5 tabular-nums">
                                                                {{ $cat->min_players }}–{{ $cat->max_players }} pemain &middot; Maks {{ $cat->max_officials }} ofisial
                                                            </p>
                                                        </div>
                                                        <div class="text-right">
                                                            <span class="text-xs font-bold text-ink tabular-nums">
                                                                @if ($cat->fee > 0)
                                                                    Rp {{ number_format($cat->fee, 0, ',', '.') }}
                                                                @else
                                                                    Sesuai Ketentuan
                                                                @endif
                                                            </span>
                                                            <span class="block text-[11px] text-ink-subtle tabular-nums">
                                                                {{ $registered }}/{{ $cat->quota }} tim
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="mt-3 h-1.5 w-full rounded-full bg-surface-muted overflow-hidden">
                                                        <div class="h-full rounded-full bg-accent transition-[width] duration-300" style="width: {{ $fillPct }}%"></div>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="rounded-2xl border border-dashed border-line p-5 text-center text-xs text-ink-muted">
                                                    Kategori jenjang {{ $lvl['label'] }} akan segera diumumkan.
                                                </div>
                                            @endforelse
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <x-ui.empty-state title="Kategori Belum Tersedia" description="Daftar kategori pertandingan akan tampil setelah turnamen dipublikasikan." />
                            @endif
                        </div>

                        <div class="pt-2 border-t border-line flex items-center justify-between text-xs text-ink-muted">
                            <span>Butuh info layanan kontingen?</span>
                            <a
                                href="https://wa.me/{{ $theme['committee_phone_wa'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="font-semibold text-accent hover:underline"
                            >
                                WhatsApp Koordinator &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Tournament Timeline --}}
        <section class="border-t border-line bg-surface/60 py-12 lg:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-accent">Linimasa Resmi</span>
                        <h2 class="section-heading text-2xl sm:text-3xl font-extrabold text-ink mt-1">Tahapan Turnamen 2027</h2>
                    </div>
                    <p class="text-sm text-ink-muted max-w-md">
                        Pastikan sekolah Anda memenuhi setiap tenggat agar kuota dan penempatan unggulan tetap terjaga.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($timeline as $item)
                        <div class="surface-card rounded-2xl p-5 flex flex-col justify-between gap-4">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold tabular-nums text-ink-subtle">{{ $item['step'] }}</span>
                                <x-ui.badge :tone="$item['done'] ? 'success' : 'neutral'">
                                    {{ $item['done'] ? 'Selesai' : 'Terjadwal' }}
                                </x-ui.badge>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-accent">{{ $item['label'] }}</p>
                                <h3 class="text-lg font-extrabold text-ink mt-1 tabular-nums">{{ $item['date'] }}</h3>
                                <p class="text-xs text-ink-muted mt-1 leading-relaxed">{{ $item['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 3 Simple Registration Steps --}}
        <section class="border-t border-line py-12 lg:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mb-8">
                    <span class="text-xs font-bold uppercase tracking-wider text-accent">Alur Pendaftaran</span>
                    <h2 class="section-heading text-2xl sm:text-3xl font-extrabold text-ink mt-1">Tiga langkah sampai siap bertanding</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div class="surface-card rounded-2xl p-6 space-y-2.5">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-surface-muted border border-line text-xs font-bold text-ink tabular-nums">1</span>
                        <h3 class="text-base font-bold text-ink">Konfirmasi LOI &amp; Kategori</h3>
                        <p class="text-sm text-ink-muted leading-relaxed">
                            Masuk ke portal sekolah, pilih kategori tim yang diikuti, lengkapi kontak manajer, dan pilih paket akomodasi jika diperlukan.
                        </p>
                    </div>
                    <div class="surface-card rounded-2xl p-6 space-y-2.5">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-surface-muted border border-line text-xs font-bold text-ink tabular-nums">2</span>
                        <h3 class="text-base font-bold text-ink">Isi Roster &amp; Berkas Privat</h3>
                        <p class="text-sm text-ink-muted leading-relaxed">
                            Daftarkan pemain beserta nomor punggung dan ofisial tim, lalu unggah dokumen keabsahan ke penyimpanan privat terenkripsi.
                        </p>
                    </div>
                    <div class="surface-card rounded-2xl p-6 space-y-2.5">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-surface-muted border border-line text-xs font-bold text-ink tabular-nums">3</span>
                        <h3 class="text-base font-bold text-ink">Tagihan &amp; Siap Tip-off</h3>
                        <p class="text-sm text-ink-muted leading-relaxed">
                            Unduh faktur resmi dengan rincian diskon multi-tim otomatis, unggah bukti transfer, dan pantau jadwal pertandingan langsung.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-line bg-surface py-8 pb-[calc(2rem+env(safe-area-inset-bottom,0px))]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 text-xs text-ink-muted">
            <div class="flex flex-col items-center gap-4 sm:flex-row sm:justify-between">
                <x-ui.brand-logos size="md" tone="muted" />
                @if (! empty($theme['socials']))
                    @php
                        $socialLabels = [
                            'facebook' => 'Facebook',
                            'instagram' => 'Instagram',
                            'tiktok' => 'TikTok',
                            'youtube' => 'YouTube',
                            'x' => 'X (Twitter)',
                        ];
                    @endphp
                    <div class="flex items-center gap-1.5" aria-label="Sosial media resmi panitia">
                        @foreach ($theme['socials'] as $platform => $url)
                            <a
                                href="{{ $url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Jamboree Kaina di {{ $socialLabels[$platform] ?? ucfirst($platform) }}"
                                class="pressable inline-flex h-9 w-9 items-center justify-center rounded-full border border-line bg-surface text-ink-muted transition hover:border-accent-border hover:text-accent"
                            >
                                <x-ui.social-icon :platform="$platform" class="h-4 w-4" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-line pt-4 text-center sm:flex-row sm:text-left">
                <p>&copy; {{ date('Y') }} Basketball Jamboree Kaina Indonesia. Seluruh hak cipta dilindungi.</p>
                <div class="flex flex-wrap items-center justify-center gap-4">
                    <a href="{{ route('schedule.index') }}" class="hover:text-ink transition">Jadwal &amp; Klasemen</a>
                    <a href="mailto:{{ $theme['committee_email'] }}" class="hover:text-ink transition">{{ $theme['committee_email'] }}</a>
                    <a href="https://wa.me/{{ $theme['committee_phone_wa'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-ink transition tabular-nums">{{ $theme['committee_phone'] }}</a>
                </div>
            </div>
        </div>
    </footer>
</div>
</x-layouts.app>
