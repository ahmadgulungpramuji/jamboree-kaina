<div class="min-h-dvh flex flex-col pb-24 sm:pb-16">
    {{-- Global Livewire Top Progress Indicator --}}
    <div wire:loading.delay.shortest class="fixed top-0 inset-x-0 z-50 h-0.5 bg-accent/25 overflow-hidden">
        <div class="h-full w-1/2 bg-accent animate-pulse"></div>
    </div>

    {{-- Sticky Translucent Header --}}
    <header class="sticky top-0 z-40 glass-chrome border-b border-line pt-[env(safe-area-inset-top,0px)] no-print">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('portal.dashboard') }}" class="pressable inline-flex items-center flex-1 min-w-0 rounded-xl">
                <x-ui.brand-mark title="Bagan & Jadwal Tim" :subtitle="$school?->name ?? 'Portal Pendaftar'" />
            </a>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a href="{{ route('portal.dashboard') }}" class="btn-ghost text-xs whitespace-nowrap">
                    &larr; Kembali ke Portal
                </a>

                <x-ui.theme-toggle />
            </div>
        </div>
    </header>

    <main class="flex-1 mx-auto max-w-7xl w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
        <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink">Bagan &amp; Jadwal Pertandingan Tim</h1>
                    <p class="text-xs sm:text-sm text-ink-muted mt-1">
                        Pantau klasemen grup, jadwal pertandingan, dan jalur bagan untuk setiap tim yang Anda daftarkan.
                    </p>
                </div>
                @if ($tournament)
                    <span class="text-xs font-medium text-ink-muted">{{ $tournament->name }}</span>
                @endif
            </div>

            @if ($teams->isEmpty())
                <div class="rounded-2xl border border-dashed border-line p-8 text-center space-y-2">
                    <p class="text-sm font-semibold text-ink">Belum ada tim terdaftar</p>
                    <p class="text-xs text-ink-muted">Silakan lengkapi konfirmasi keikutsertaan (LOI) terlebih dahulu di halaman Portal Pendaftar.</p>
                    <div class="pt-2">
                        <a href="{{ route('portal.dashboard') }}" class="btn-primary text-xs">Buka Portal Pendaftar</a>
                    </div>
                </div>
            @else
                {{-- Team Selector Tabs (without any division label) --}}
                <div class="flex flex-wrap gap-2 pt-2 border-t border-line" role="tablist" aria-label="Pilih Tim">
                    @foreach ($teams as $team)
                        @php $isSelected = $selectedTeam && $selectedTeam->id === $team->id; @endphp
                        <button
                            type="button"
                            wire:click="selectTeam({{ $team->id }})"
                            role="tab"
                            aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                            class="pressable px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-colors border {{ $isSelected ? 'bg-accent text-white border-accent shadow-sm' : 'bg-surface text-ink-muted border-line hover:text-ink' }}"
                        >
                            {{ $team->display_name }}
                        </button>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($selectedTeam !== null)
            @if ($selectedTeam->tournament_group_id !== null && $selectedTeam->tournamentGroup !== null)
                {{-- Group Stage View: Standings + Group Matches --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <section class="lg:col-span-5 surface-card rounded-[20px] p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base sm:text-lg font-bold text-ink">
                                Klasemen {{ $selectedTeam->tournamentGroup->name }}
                            </h2>
                            <x-ui.badge tone="neutral">{{ $selectedTeam->category->display_name }}</x-ui.badge>
                        </div>

                        @if (empty($standings))
                            <p class="text-xs sm:text-sm text-ink-muted">Belum ada data klasemen pada grup ini.</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs sm:text-sm">
                                    <thead>
                                        <tr class="border-b border-line text-ink-muted text-[11px] uppercase tracking-wider">
                                            <th class="py-2 pr-2">#</th>
                                            <th class="py-2 pr-2">Tim</th>
                                            <th class="py-2 px-1.5 text-center">Main</th>
                                            <th class="py-2 px-1.5 text-center">M</th>
                                            <th class="py-2 px-1.5 text-center">K</th>
                                            <th class="py-2 px-1.5 text-center">Sel</th>
                                            <th class="py-2 pl-2 text-right">Poin</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($standings as $row)
                                            @php $isOwn = $row['team_id'] === $selectedTeam->id; @endphp
                                            <tr class="{{ $isOwn ? 'bg-accent/10 font-semibold' : '' }}">
                                                <td class="py-2.5 pr-2 text-ink-muted">{{ $row['rank'] }}</td>
                                                <td class="py-2.5 pr-2 text-ink">
                                                    {{ $row['team_name'] }}
                                                    @if ($isOwn)
                                                        <span class="ml-1 text-[10px] font-bold text-accent">(Tim Anda)</span>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-1.5 text-center">{{ $row['played'] }}</td>
                                                <td class="py-2.5 px-1.5 text-center">{{ $row['won'] }}</td>
                                                <td class="py-2.5 px-1.5 text-center">{{ $row['lost'] }}</td>
                                                <td class="py-2.5 px-1.5 text-center">{{ $row['goal_diff'] >= 0 ? '+'.$row['goal_diff'] : $row['goal_diff'] }}</td>
                                                <td class="py-2.5 pl-2 text-right font-bold">{{ $row['points'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>

                    <section class="lg:col-span-7 surface-card rounded-[20px] p-5 sm:p-6 space-y-4">
                        <h2 class="text-base sm:text-lg font-bold text-ink">Jadwal &amp; Hasil Pertandingan Grup</h2>

                        @if ($groupMatches->isEmpty())
                            <div class="rounded-2xl border border-dashed border-line p-6 text-center text-xs sm:text-sm text-ink-muted">
                                Jadwal pertandingan grup sedang disusun panitia.
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($groupMatches as $match)
                                    @php
                                        $involvesTeam = $match->home_team_id === $selectedTeam->id || $match->away_team_id === $selectedTeam->id;
                                    @endphp
                                    <div class="rounded-2xl border p-4 space-y-2 {{ $involvesTeam ? 'border-accent/50 bg-accent/5' : 'border-line bg-surface' }}">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-ink-muted">
                                            <span class="font-semibold">Pertandingan #{{ $match->match_number }} &middot; {{ $match->court }}</span>
                                            <span>{{ $match->scheduled_at ? $match->scheduled_at->translatedFormat('d M Y, H:i') : 'Jadwal menyusul' }}</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-3 text-xs sm:text-sm font-semibold text-ink">
                                            <span class="flex-1 {{ $match->home_team_id === $selectedTeam->id ? 'text-accent' : '' }}">
                                                {{ $match->homeTeam?->school_display_name ?? 'TBD' }}
                                            </span>
                                            <span class="px-3 py-1 rounded-lg bg-surface-subtle border border-line text-xs font-bold shrink-0">
                                                @if ($match->status === \App\Enums\MatchStatus::COMPLETED)
                                                    {{ $match->home_score }} - {{ $match->away_score }}
                                                @else
                                                    VS
                                                @endif
                                            </span>
                                            <span class="flex-1 text-right {{ $match->away_team_id === $selectedTeam->id ? 'text-accent' : '' }}">
                                                {{ $match->awayTeam?->school_display_name ?? 'TBD' }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                </div>
            @elseif ($bracketRounds->isNotEmpty())
                {{-- Knockout Bracket Tree View --}}
                <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-ink">Bagan Pertandingan Sistem Gugur</h2>
                            <p class="text-xs text-ink-muted">Jalur tim Anda ditandai dengan warna aksen.</p>
                        </div>
                        <x-ui.badge tone="neutral">{{ $selectedTeam->category->display_name }}</x-ui.badge>
                    </div>

                    <div class="overflow-x-auto pb-2">
                        <div class="flex gap-6 min-w-max items-stretch">
                            @foreach ($bracketRounds as $roundNum => $matches)
                                @php
                                    $firstMatch = $matches->first();
                                    $roundTitle = $firstMatch ? $firstMatch->round->label() : 'Babak '.$roundNum;
                                @endphp
                                <div class="w-72 flex flex-col gap-3">
                                    <div class="px-3 py-1.5 rounded-xl bg-surface-subtle border border-line text-xs font-bold text-ink text-center">
                                        {{ $roundTitle }}
                                    </div>

                                    <div class="flex-1 flex flex-col justify-around gap-4">
                                        @foreach ($matches as $match)
                                            @php
                                                $isMyMatch = $match->home_team_id === $selectedTeam->id || $match->away_team_id === $selectedTeam->id;
                                                $isBye = $match->notes === 'Lolos otomatis (BYE)';
                                            @endphp
                                            <div class="rounded-2xl border p-3.5 space-y-2 {{ $isMyMatch ? 'border-accent bg-accent/5 shadow-sm' : 'border-line bg-surface' }}">
                                                <div class="flex items-center justify-between text-[11px] text-ink-muted">
                                                    <span>#{{ $match->match_number }}</span>
                                                    <span>
                                                        @if ($isBye)
                                                            BYE
                                                        @elseif ($match->scheduled_at)
                                                            {{ $match->scheduled_at->translatedFormat('d M, H:i') }}
                                                        @else
                                                            {{ $match->status->label() }}
                                                        @endif
                                                    </span>
                                                </div>

                                                <div class="space-y-1.5 text-xs">
                                                    <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg {{ $match->home_team_id === $selectedTeam->id ? 'bg-accent/15 font-bold text-accent' : 'bg-surface-subtle text-ink' }}">
                                                        <span class="truncate">{{ $match->homeTeam?->school_display_name ?? 'Menunggu Pemenang' }}</span>
                                                        <span class="font-bold shrink-0">{{ $match->status === \App\Enums\MatchStatus::COMPLETED && ! $isBye ? $match->home_score : '-' }}</span>
                                                    </div>
                                                    <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg {{ $match->away_team_id === $selectedTeam->id ? 'bg-accent/15 font-bold text-accent' : 'bg-surface-subtle text-ink' }}">
                                                        <span class="truncate">{{ $isBye ? 'BYE' : ($match->awayTeam?->school_display_name ?? 'Menunggu Pemenang') }}</span>
                                                        <span class="font-bold shrink-0">{{ $match->status === \App\Enums\MatchStatus::COMPLETED && ! $isBye ? $match->away_score : '-' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @else
                {{-- Empty State: Drawing not yet executed --}}
                <section class="surface-card rounded-[20px] p-8 sm:p-12 text-center space-y-2">
                    <h2 class="text-base sm:text-lg font-bold text-ink">{{ $selectedTeam->display_name }}</h2>
                    <p class="text-xs sm:text-sm text-ink-muted">
                        Bagan dan jadwal pertandingan sedang disusun panitia.
                    </p>
                </section>
            @endif
        @endif
    </main>
</div>
