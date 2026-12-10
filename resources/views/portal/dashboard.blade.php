@php
    $displaySchoolName = str_starts_with((string) $school->name, 'Sekolah Belum Diisi')
        ? 'Lengkapi Data Sekolah'
        : $school->name;
    $displaySchoolCity = ($school->city === '-' || str_starts_with((string) $school->name, 'Sekolah Belum Diisi'))
        ? 'Kota belum diisi'
        : $school->city;
@endphp
<div class="min-h-dvh flex flex-col pb-28 sm:pb-16 overflow-x-clip">
    {{-- Global Livewire Top Progress Indicator --}}
    <div wire:loading.delay.shortest class="fixed top-0 inset-x-0 z-50 h-0.5 bg-accent/25 overflow-hidden">
        <div class="h-full w-1/2 bg-accent animate-pulse"></div>
    </div>

    {{-- Sticky Translucent Header --}}
    <header class="sticky top-0 z-40 glass-chrome border-b border-line pt-[env(safe-area-inset-top,0px)] no-print">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="pressable inline-flex items-center flex-1 min-w-0 rounded-xl">
                <x-ui.brand-mark title="Portal Pendaftar" :subtitle="$displaySchoolName" />
            </a>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a href="{{ route('portal.brackets') }}" class="hidden md:inline-flex btn-ghost text-xs whitespace-nowrap">
                    Bagan &amp; Jadwal Tim
                </a>
                <a href="{{ route('schedule.index') }}" class="hidden md:inline-flex btn-ghost text-xs whitespace-nowrap">
                    Jadwal &amp; Klasemen
                </a>

                <x-ui.theme-toggle />

                <div class="hidden sm:block text-right pl-2 border-l border-line">
                    <span class="text-xs font-semibold text-ink block leading-tight">{{ auth()->user()?->name }}</span>
                    <span class="text-[11px] text-ink-muted block leading-tight">{{ $tournament->name }}</span>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="pressable inline-flex min-h-[40px] items-center justify-center rounded-xl border border-line bg-surface px-3 sm:px-3.5 text-xs font-semibold text-ink-muted whitespace-nowrap hover:text-rose-600 dark:hover:text-rose-400 hover:border-rose-500/30">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- Main Workspace --}}
    <main class="flex-1 mx-auto max-w-7xl w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
        {{-- Accessible Flash Banners (paired with live Toast notifications) --}}
        @if (session()->has('success'))
            <div class="rounded-2xl border border-emerald-500/25 bg-emerald-500/10 px-4 py-3 text-xs sm:text-sm text-emerald-800 dark:text-emerald-200 flex items-center gap-2.5" role="status">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if (session()->has('error'))
            <div class="rounded-2xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-xs sm:text-sm text-rose-800 dark:text-rose-200 flex items-center gap-2.5" role="alert">
                <svg class="w-4 h-4 text-rose-600 dark:text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
        @endif

        {{-- School Identity, Deadlines & 4-Step Desktop Stepper --}}
        @php
            $regTone = match ($registration->status->color()) {
                'success' => 'success',
                'warning' => 'warning',
                'danger' => 'danger',
                default => 'neutral',
            };
        @endphp
        <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-6 no-print">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge :tone="$regTone" :dot="true">{{ $registration->status->label() }}</x-ui.badge>
                        @if ($registration->entry_path === \App\Enums\EntryPath::INVITED && $registration->invitation)
                            <x-ui.badge tone="accent" :dot="true">Undangan Jalur Prestasi</x-ui.badge>
                        @endif
                    </div>
                    <h1 class="section-heading text-2xl sm:text-3xl font-extrabold text-ink">{{ $displaySchoolName }}</h1>
                    <p class="text-xs sm:text-sm text-ink-muted">
                        {{ $displaySchoolCity }} &middot; Jenjang: {{ !empty($school->level_flags) ? strtoupper(implode('/', $school->level_flags)) : 'Belum dipilih' }}
                    </p>
                    <div class="md:hidden flex flex-wrap items-center gap-2 pt-1">
                        <a href="{{ route('portal.brackets') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface-muted/60 px-3 py-1.5 text-xs font-semibold text-ink hover:border-line-strong">
                            Bagan &amp; Jadwal Tim
                        </a>
                        <a href="{{ route('schedule.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface-muted/60 px-3 py-1.5 text-xs font-semibold text-ink-muted hover:text-ink hover:border-line-strong">
                            Jadwal &amp; Klasemen
                        </a>
                    </div>
                </div>

                {{-- Deadlines + Completion Pill --}}
                <div class="grid grid-cols-3 gap-2 sm:gap-3 shrink-0">
                    <div class="rounded-xl border border-line bg-surface-muted/60 px-2.5 py-2 sm:px-3.5 sm:py-2.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-ink-subtle block truncate">Tenggat LOI</span>
                        <span class="text-[11px] sm:text-sm font-bold text-ink tabular-nums block">{{ $tournament->loi_deadline ? $tournament->loi_deadline->translatedFormat('d M Y') : '14 Des 2026' }}</span>
                    </div>
                    <div class="rounded-xl border border-line bg-surface-muted/60 px-2.5 py-2 sm:px-3.5 sm:py-2.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-ink-subtle block truncate">Tenggat Roster</span>
                        <span class="text-[11px] sm:text-sm font-bold text-ink tabular-nums block">{{ $tournament->roster_deadline ? $tournament->roster_deadline->translatedFormat('d M Y') : '10 Jan 2027' }}</span>
                    </div>
                    <div class="rounded-xl border border-accent-border bg-accent-soft px-2.5 py-2 sm:px-3.5 sm:py-2.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-accent block truncate">Progres</span>
                        <span class="text-[11px] sm:text-sm font-extrabold text-ink tabular-nums block">{{ $completionStats['completed'] }}/{{ $completionStats['total'] }} Tahap</span>
                    </div>
                </div>
            </div>

            {{-- Desktop 4-Step Segmented Stepper --}}
            <nav aria-label="Tahapan pendaftaran" class="hidden sm:grid sm:grid-cols-4 gap-2.5 pt-5 border-t border-line">
                @php
                    $tabs = [
                        [
                            'key' => 'loi',
                            'step' => 'Tahap 1',
                            'title' => 'Konfirmasi LOI',
                            'meta' => count($selectedCategories) . ' kategori',
                            'done' => $completionStats['loi_done'],
                        ],
                        [
                            'key' => 'roster',
                            'step' => 'Tahap 2',
                            'title' => 'Roster Tim',
                            'meta' => $registration->teams->count() . ' tim terdaftar',
                            'done' => $completionStats['roster_done'],
                        ],
                        [
                            'key' => 'documents',
                            'step' => 'Tahap 3',
                            'title' => 'Berkas Keabsahan',
                            'meta' => $allDocs->count() . ' dokumen',
                            'done' => $completionStats['docs_done'],
                        ],
                        [
                            'key' => 'summary',
                            'step' => 'Tahap 4',
                            'title' => 'Ringkasan & Biaya',
                            'meta' => 'Rp ' . number_format($pricing['final_total'], 0, ',', '.'),
                            'done' => $completionStats['payment_done'],
                        ],
                    ];
                @endphp

                @foreach ($tabs as $tab)
                    @php
                        $isActive = $activeTab === $tab['key'];
                        $isLocked = $stepLocks[$tab['key']] ?? false;
                    @endphp
                    <button
                        wire:click="setTab('{{ $tab['key'] }}')"
                        type="button"
                        class="pressable flex flex-col items-start p-3.5 rounded-2xl border text-left transition {{ $isActive ? 'border-accent bg-accent-soft' : ($isLocked ? 'border-line bg-surface-muted/25 opacity-80 hover:opacity-100 hover:bg-surface-muted/50' : 'border-line bg-surface-muted/40 hover:bg-surface-muted/80') }}"
                    >
                        <div class="flex items-center justify-between w-full gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider {{ $isActive ? 'text-accent' : 'text-ink-subtle' }}">{{ $tab['step'] }}</span>
                            @if ($tab['done'])
                                <span class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-emerald-500 text-white" aria-label="Selesai">
                                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                            @elseif ($isLocked)
                                <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-surface-muted border border-line text-ink-subtle" aria-label="Terkunci" title="Selesaikan tahap sebelumnya terlebih dahulu">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                </span>
                            @endif
                        </div>
                        <span class="text-sm font-bold text-ink mt-1">{{ $tab['title'] }}</span>
                        <span class="text-xs text-ink-muted mt-0.5 tabular-nums">{{ $isLocked ? 'Terkunci' : $tab['meta'] }}</span>
                    </button>
                @endforeach
            </nav>
        </section>

        {{-- Active Tab Panel --}}
        @if ($activeTab === 'loi')
            @include('portal.partials.tab-loi')
        @elseif ($activeTab === 'roster')
            @include('portal.partials.tab-roster')
        @elseif ($activeTab === 'documents')
            @include('portal.partials.tab-documents')
        @elseif ($activeTab === 'summary')
            @include('portal.partials.tab-summary')
        @endif
    </main>

    {{-- Mobile Bottom Dock Navigation (Native App Feel) --}}
    <nav
        aria-label="Navigasi cepat portal"
        class="sm:hidden fixed inset-x-0 bottom-0 z-40 glass-chrome border-t border-line pb-[env(safe-area-inset-bottom,0px)] no-print"
    >
        <div class="grid grid-cols-4 h-16 px-1">
            @foreach ([
                ['key' => 'loi', 'label' => 'LOI', 'icon' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z'],
                ['key' => 'roster', 'label' => 'Roster', 'icon' => 'M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z'],
                ['key' => 'documents', 'label' => 'Berkas', 'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z'],
                ['key' => 'summary', 'label' => 'Tagihan', 'icon' => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z'],
            ] as $dock)
                @php
                    $isDockActive = $activeTab === $dock['key'];
                    $isDockLocked = $stepLocks[$dock['key']] ?? false;
                @endphp
                <button
                    wire:click="setTab('{{ $dock['key'] }}')"
                    type="button"
                    class="pressable relative flex flex-col items-center justify-center gap-1 rounded-xl {{ $isDockActive ? 'text-accent' : ($isDockLocked ? 'text-ink-subtle opacity-75' : 'text-ink-muted') }}"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isDockActive ? '2.2' : '1.7' }}" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $dock['icon'] }}" />
                    </svg>
                    @if ($isDockLocked)
                        <span class="absolute top-1.5 right-4 inline-flex h-3.5 w-3.5 items-center justify-center rounded-full bg-surface border border-line text-ink-subtle" aria-hidden="true">
                            <svg class="w-2 h-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </span>
                    @endif
                    <span class="text-[11px] font-bold">{{ $dock['label'] }}</span>
                </button>
            @endforeach
        </div>
    </nav>

    {{-- Reusable Confirmation Dialog --}}
    <x-ui.confirm-dialog />
</div>
