<x-layouts.app :use-livewire="false" :title="'Jadwal, Hasil & Klasemen — ' . ($tournament->name ?? 'Basketball Jamboree 2027')">
<div class="min-h-dvh flex flex-col pb-16" data-schedule-root>
    <x-ui.navbar active="schedule" title="Jadwal & Klasemen" :subtitle="$tournament->name ?? 'Basketball Jamboree 2027'" />

    <main class="flex-1 mx-auto max-w-7xl w-full px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        {{-- Page Header + Category Switcher --}}
        <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-6">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <x-ui.badge tone="accent">Pusat Pertandingan Resmi</x-ui.badge>
                    <h1 class="display-heading text-2xl sm:text-4xl font-extrabold text-ink mt-2.5">
                        Jadwal Pertandingan &amp; Klasemen
                    </h1>
                    <p class="text-sm text-ink-muted mt-1.5 max-w-2xl">
                        Pantau pembaruan jadwal, skor pertandingan langsung, serta peringkat klasemen fase grup {{ $tournament->name ?? 'Basketball Jamboree Kaina Indonesia 2027' }}.
                    </p>
                </div>
                <div class="rounded-2xl border border-line bg-surface-muted/70 px-4 py-3 text-left md:text-right shrink-0">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle block">Lokasi Pertandingan</span>
                    <span class="text-xs sm:text-sm font-bold text-ink">{{ $tournament->venue ?? 'GOR Darma Ayu, Kab. Indramayu' }}</span>
                </div>
            </div>

            {{-- Category Pills (Horizontal Scroll Snap on Mobile) --}}
            @if ($categories->isNotEmpty())
                <div class="border-t border-line pt-5">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-subtle block mb-3">Pilih Kategori Tanding</span>
                    <div class="snap-strip gap-2 pb-1">
                        @foreach ($categories as $cat)
                            @php
                                $isCurrent = $selectedCategory?->id === $cat->id;
                            @endphp
                            <a
                                href="{{ route('schedule.index', ['category' => $cat->id]) }}"
                                class="pressable inline-flex items-center min-h-[40px] px-4 rounded-xl text-xs font-semibold border transition {{ $isCurrent ? 'bg-accent text-accent-fg border-accent shadow-xs' : 'bg-surface-muted/60 border-line text-ink-muted hover:text-ink hover:border-line-strong' }}"
                            >
                                {{ $cat->display_name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        @if (! $selectedCategory)
            <x-ui.empty-state
                title="Belum Ada Kategori Pertandingan"
                description="Kategori pertandingan akan tampil setelah dikonfigurasi dan dipublikasikan oleh penyelenggara."
            />
        @else
            {{-- Mobile Section Switcher (Klasemen vs Jadwal) --}}
            <div class="sm:hidden grid grid-cols-2 gap-1.5 rounded-xl bg-surface-muted p-1 border border-line" role="tablist">
                <button
                    type="button"
                    role="tab"
                    data-tab-group="schedule-mobile"
                    data-tab-trigger="matches"
                    data-active="true"
                    aria-selected="true"
                    class="pressable min-h-[42px] rounded-lg text-xs font-bold data-[active=true]:bg-surface data-[active=true]:text-ink data-[active=true]:shadow-xs text-ink-muted"
                >
                    Jadwal &amp; Skor
                </button>
                <button
                    type="button"
                    role="tab"
                    data-tab-group="schedule-mobile"
                    data-tab-trigger="standings"
                    data-active="false"
                    aria-selected="false"
                    class="pressable min-h-[42px] rounded-lg text-xs font-bold data-[active=true]:bg-surface data-[active=true]:text-ink data-[active=true]:shadow-xs text-ink-muted"
                >
                    Klasemen Grup
                </button>
            </div>

            {{-- Standings Section --}}
            <section data-tab-group="schedule-mobile" data-tab-panel="standings" class="hidden sm:block space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h2 class="section-heading text-lg sm:text-xl font-extrabold text-ink">
                        Klasemen Fase Grup &mdash; {{ $selectedCategory->display_name }}
                    </h2>
                    <span class="text-xs font-medium text-ink-muted tabular-nums">Aturan poin: Menang = 2 &middot; Kalah = 1</span>
                </div>

                @if (empty($groupsWithStandings))
                    <x-ui.empty-state
                        title="Belum Ada Pembagian Grup"
                        description="Pembagian grup untuk kategori {{ $selectedCategory->display_name }} akan diumumkan setelah Technical Meeting."
                    />
                @else
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        @foreach ($groupsWithStandings as $item)
                            <div class="surface-card rounded-2xl overflow-hidden">
                                <div class="flex items-center justify-between px-5 py-4 border-b border-line bg-surface-muted/40">
                                    <h3 class="font-bold text-ink text-base">{{ $item['group']->name }}</h3>
                                    <x-ui.badge tone="neutral">{{ count($item['standings']) }} Tim</x-ui.badge>
                                </div>

                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs border-collapse">
                                        <thead>
                                            <tr class="border-b border-line text-ink-subtle uppercase tracking-wider text-[11px] font-semibold">
                                                <th class="py-3 pl-5 pr-2 w-12">Pos</th>
                                                <th class="py-3 px-3">Sekolah / Tim</th>
                                                <th class="py-3 px-2 text-center">Main</th>
                                                <th class="py-3 px-2 text-center">M</th>
                                                <th class="py-3 px-2 text-center">K</th>
                                                <th class="py-3 px-2 text-center">Poin</th>
                                                <th class="py-3 pl-2 pr-5 text-right">Selisih</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            @foreach ($item['standings'] as $st)
                                                @php
                                                    $isTopTwo = $st['rank'] <= 2;
                                                @endphp
                                                <tr class="hover:bg-surface-muted/40 transition {{ $isTopTwo ? 'font-semibold' : '' }}">
                                                    <td class="py-3 pl-5 pr-2 relative">
                                                        @if ($isTopTwo)
                                                            <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-accent" aria-hidden="true"></span>
                                                        @endif
                                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-[11px] font-bold tabular-nums {{ $isTopTwo ? 'bg-accent-soft text-accent' : 'bg-surface-muted text-ink-muted' }}">
                                                            {{ $st['rank'] }}
                                                        </span>
                                                    </td>
                                                    <td class="py-3 px-3 text-ink">{{ $st['team_name'] }}</td>
                                                    <td class="py-3 px-2 text-center text-ink-muted tabular-nums">{{ $st['played'] }}</td>
                                                    <td class="py-3 px-2 text-center text-emerald-600 dark:text-emerald-400 font-bold tabular-nums">{{ $st['won'] }}</td>
                                                    <td class="py-3 px-2 text-center text-rose-600 dark:text-rose-400 tabular-nums">{{ $st['lost'] }}</td>
                                                    <td class="py-3 px-2 text-center font-extrabold text-ink bg-surface-muted/50 tabular-nums">{{ $st['points'] }}</td>
                                                    <td class="py-3 pl-2 pr-5 text-right font-mono tabular-nums {{ $st['goal_diff'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($st['goal_diff'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-ink-muted') }}">
                                                        {{ $st['goal_diff'] > 0 ? '+' . $st['goal_diff'] : $st['goal_diff'] }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Matches Section with Client-Side Filter --}}
            <section data-tab-group="schedule-mobile" data-tab-panel="matches" class="space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <h2 class="section-heading text-lg sm:text-xl font-extrabold text-ink">
                        Jadwal &amp; Hasil Pertandingan
                    </h2>

                    @if ($matches->isNotEmpty())
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                            <div class="relative">
                                <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-ink-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                </svg>
                                <input
                                    type="search"
                                    data-schedule-search
                                    placeholder="Cari nama sekolah atau lapangan..."
                                    class="input-field pl-10 sm:w-64 text-sm"
                                />
                            </div>

                            <div class="snap-strip gap-1.5 rounded-xl bg-surface-muted p-1 border border-line">
                                @foreach ([
                                    'all' => 'Semua',
                                    'in_progress' => 'Berlangsung',
                                    'scheduled' => 'Terjadwal',
                                    'completed' => 'Selesai',
                                ] as $statusKey => $statusLabel)
                                    <button
                                        type="button"
                                        data-schedule-status="{{ $statusKey }}"
                                        data-active="{{ $statusKey === 'all' ? 'true' : 'false' }}"
                                        aria-pressed="{{ $statusKey === 'all' ? 'true' : 'false' }}"
                                        class="pressable min-h-[36px] px-3 rounded-lg text-xs font-semibold transition data-[active=true]:bg-surface data-[active=true]:text-ink data-[active=true]:shadow-xs text-ink-muted"
                                    >
                                        {{ $statusLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                @if ($matches->isEmpty())
                    <x-ui.empty-state
                        title="Belum Ada Jadwal Pertandingan"
                        description="Pertandingan untuk kategori {{ $selectedCategory->display_name }} belum dijadwalkan."
                    />
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($matches as $match)
                            @php
                                $homeName = $match->homeTeam?->registration?->school?->name ?? 'Menunggu Pemenang';
                                $awayName = $match->awayTeam?->registration?->school?->name ?? 'Menunggu Pemenang';
                                $hasScore = in_array($match->status->value, ['completed', 'in_progress'], true);
                                $homeWins = $match->status->value === 'completed' && $match->home_score > $match->away_score;
                                $awayWins = $match->status->value === 'completed' && $match->away_score > $match->home_score;
                                $statusTone = match ($match->status->color()) {
                                    'success' => 'success',
                                    'warning' => 'warning',
                                    'danger' => 'danger',
                                    default => 'neutral',
                                };
                            @endphp
                            <article
                                data-match-card
                                data-match-status="{{ $match->status->value }}"
                                data-match-search="{{ $homeName }} {{ $awayName }} {{ $match->court }} {{ $match->tournamentGroup?->name }}"
                                class="surface-card hover-lift rounded-2xl p-5 flex flex-col justify-between gap-4"
                            >
                                <div class="flex items-center justify-between gap-2 pb-3 border-b border-line">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-ink-subtle tabular-nums">
                                        Laga #{{ $match->match_number }} &middot; {{ $match->tournamentGroup?->name ?? $match->round->label() }}
                                    </span>
                                    <x-ui.badge :tone="$statusTone" :dot="$match->status->value === 'in_progress'">
                                        {{ $match->status->label() }}
                                    </x-ui.badge>
                                </div>

                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="min-w-0 flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full shrink-0 {{ $homeWins ? 'bg-accent' : 'bg-line-strong' }}" aria-hidden="true"></span>
                                            <span class="text-sm {{ $homeWins ? 'font-bold text-ink' : 'font-semibold text-ink-muted' }} truncate">{{ $homeName }}</span>
                                        </div>
                                        <span class="text-lg font-extrabold tabular-nums {{ $hasScore ? ($homeWins ? 'text-ink' : 'text-ink-muted') : 'text-ink-subtle' }}">
                                            {{ $hasScore ? $match->home_score : '—' }}
                                        </span>
                                    </div>

                                    <div class="flex items-center justify-between gap-3">
                                        <div class="min-w-0 flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full shrink-0 {{ $awayWins ? 'bg-accent' : 'bg-line-strong' }}" aria-hidden="true"></span>
                                            <span class="text-sm {{ $awayWins ? 'font-bold text-ink' : 'font-semibold text-ink-muted' }} truncate">{{ $awayName }}</span>
                                        </div>
                                        <span class="text-lg font-extrabold tabular-nums {{ $hasScore ? ($awayWins ? 'text-ink' : 'text-ink-muted') : 'text-ink-subtle' }}">
                                            {{ $hasScore ? $match->away_score : '—' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-line flex items-center justify-between gap-2 text-xs text-ink-muted tabular-nums">
                                    <span>{{ $match->scheduled_at->translatedFormat('d M Y · H:i') }} WIB</span>
                                    <span class="truncate max-w-[140px] font-medium text-ink">{{ $match->court }}</span>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div data-schedule-empty class="hidden">
                        <x-ui.empty-state
                            title="Pertandingan Tidak Ditemukan"
                            description="Coba ubah kata kunci pencarian sekolah atau pilih filter status lainnya."
                        />
                    </div>
                @endif
            </section>
        @endif
    </main>

    <footer class="border-t border-line bg-surface py-6 pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-ink-muted">
            <x-ui.brand-logos size="sm" tone="muted" />
            <p>&copy; {{ date('Y') }} Basketball Jamboree Kaina Indonesia. Seluruh hak cipta dilindungi.</p>
        </div>
    </footer>
</div>
</x-layouts.app>
