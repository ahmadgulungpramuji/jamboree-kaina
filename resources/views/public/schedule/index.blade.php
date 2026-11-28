<x-layouts.app :title="'Jadwal, Hasil & Klasemen - ' . ($tournament->name ?? 'Turnamen Basket')">
<div class="min-h-screen bg-slate-50/70 pb-20">
    {{-- Header --}}
    <header class="border-b border-slate-200/80 bg-white/80 backdrop-blur sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="{{ route('home') }}" class="flex items-center space-x-3">
                    <div class="h-9 w-9 rounded-xl bg-orange-600 flex items-center justify-center text-white font-bold text-lg shadow-sm">
                        K
                    </div>
                    <div>
                        <span class="font-semibold tracking-tight text-slate-900 block leading-tight">Jadwal & Hasil Pertandingan</span>
                        <span class="text-xs text-slate-500 font-medium">{{ $tournament->name ?? 'Basketball Jamboree 2027' }}</span>
                    </div>
                </a>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('home') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 transition">
                    &larr; Beranda
                </a>
                @auth
                    <a href="{{ route('portal.dashboard') }}" class="text-xs font-semibold bg-orange-600 text-white px-3.5 py-1.5 rounded-lg shadow-sm hover:bg-orange-700 transition">
                        Portal Pendaftar
                    </a>
                @else
                    <a href="{{ route('login') }}" class="text-xs font-semibold bg-slate-900 text-white px-3.5 py-1.5 rounded-lg shadow-sm hover:bg-slate-800 transition">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">
        {{-- Hero Header --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <span class="text-xs font-bold text-orange-600 uppercase tracking-wider block">Official Tournament Fixtures</span>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 mt-1">Jadwal Pertandingan & Klasemen</h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        Pembaruan jadwal, skor pertandingan langsung, serta klasemen grup Basketball Jamboree Kaina Indonesia 2027.
                    </p>
                </div>
                <div class="p-3 rounded-xl border border-slate-100 bg-slate-50 text-right">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Venue Pertandingan</span>
                    <span class="text-xs font-bold text-slate-800">GOR Darma Ayu, Kab. Indramayu</span>
                </div>
            </div>

            {{-- Category Selector Tabs --}}
            @if ($categories->isNotEmpty())
                <div class="mt-6 border-t border-slate-100 pt-6">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-3">Pilih Kategori:</span>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($categories as $cat)
                            <a href="{{ route('schedule.index', ['category' => $cat->id]) }}" class="px-4 py-2 rounded-xl text-xs font-semibold transition border {{ $selectedCategory?->id === $cat->id ? 'bg-orange-600 border-orange-600 text-white shadow-sm' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                                {{ $cat->display_name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        @if (! $selectedCategory)
            <div class="text-center py-12 rounded-2xl bg-white border border-slate-200">
                <p class="text-slate-500 text-sm">Belum ada kategori yang dikonfigurasi.</p>
            </div>
        @else
            {{-- Klasemen Grup --}}
            <div class="space-y-6 mb-10">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Klasemen Fase Grup ({{ $selectedCategory->display_name }})</h2>
                    <span class="text-xs text-slate-500">Aturan: Menang = 2 pts &bull; Kalah = 1 pt</span>
                </div>

                @if (empty($groupsWithStandings))
                    <div class="p-8 text-center rounded-2xl border border-dashed border-slate-200 bg-white">
                        <p class="text-xs text-slate-500">Belum ada pembagian grup untuk kategori ini.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        @foreach ($groupsWithStandings as $item)
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                                    <h3 class="font-bold text-slate-900 text-base">{{ $item['group']->name }}</h3>
                                    <span class="text-xs font-semibold text-slate-400">{{ count($item['standings']) }} Tim</span>
                                </div>

                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs border-collapse">
                                        <thead>
                                            <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider font-semibold">
                                                <th class="py-2.5 px-2">Pos</th>
                                                <th class="py-2.5 px-3">Nama Tim</th>
                                                <th class="py-2.5 px-2 text-center">Main</th>
                                                <th class="py-2.5 px-2 text-center">M</th>
                                                <th class="py-2.5 px-2 text-center">K</th>
                                                <th class="py-2.5 px-2 text-center">Poin</th>
                                                <th class="py-2.5 px-3 text-right">Selisih</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($item['standings'] as $st)
                                                <tr class="hover:bg-slate-50/70 transition {{ $st['rank'] <= 2 ? 'font-semibold' : '' }}">
                                                    <td class="py-2.5 px-2">
                                                        <span class="w-5 h-5 rounded-full inline-flex items-center justify-center text-[10px] {{ $st['rank'] <= 2 ? 'bg-orange-100 text-orange-700 font-bold' : 'bg-slate-100 text-slate-600' }}">
                                                            {{ $st['rank'] }}
                                                        </span>
                                                    </td>
                                                    <td class="py-2.5 px-3 text-slate-900">{{ $st['team_name'] }}</td>
                                                    <td class="py-2.5 px-2 text-center text-slate-600">{{ $st['played'] }}</td>
                                                    <td class="py-2.5 px-2 text-center text-emerald-700 font-bold">{{ $st['won'] }}</td>
                                                    <td class="py-2.5 px-2 text-center text-rose-700">{{ $st['lost'] }}</td>
                                                    <td class="py-2.5 px-2 text-center font-bold text-slate-900 bg-orange-50/50">{{ $st['points'] }}</td>
                                                    <td class="py-2.5 px-3 text-right font-mono {{ $st['goal_diff'] > 0 ? 'text-emerald-700' : ($st['goal_diff'] < 0 ? 'text-rose-700' : 'text-slate-500') }}">
                                                        {{ $st['goal_diff'] > 0 ? '+'.$st['goal_diff'] : $st['goal_diff'] }}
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
            </div>

            {{-- Jadwal & Skor Pertandingan --}}
            <div class="space-y-6">
                <h2 class="text-lg font-bold text-slate-900">Jadwal & Hasil Pertandingan</h2>

                @if ($matches->isEmpty())
                    <div class="p-8 text-center rounded-2xl border border-dashed border-slate-200 bg-white">
                        <p class="text-xs text-slate-500">Belum ada pertandingan yang dijadwalkan pada kategori ini.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($matches as $match)
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                        <span class="text-[11px] font-bold text-slate-400">Game #{{ $match->match_number }} &bull; {{ $match->tournamentGroup?->name ?? $match->round->label() }}</span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $match->status->color() === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($match->status->color() === 'warning' ? 'bg-amber-50 text-amber-700 border border-amber-200 animate-pulse' : 'bg-slate-100 text-slate-600') }}">
                                            {{ $match->status->label() }}
                                        </span>
                                    </div>

                                    <div class="py-4 space-y-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-slate-900 truncate max-w-[180px]">{{ $match->homeTeam?->registration?->school?->name ?? 'TBD' }}</span>
                                            <span class="text-base font-bold font-mono {{ $match->status->value === 'completed' ? 'text-slate-900' : 'text-slate-300' }}">
                                                {{ $match->status->value === 'completed' || $match->status->value === 'in_progress' ? $match->home_score : '-' }}
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-slate-900 truncate max-w-[180px]">{{ $match->awayTeam?->registration?->school?->name ?? 'TBD' }}</span>
                                            <span class="text-base font-bold font-mono {{ $match->status->value === 'completed' ? 'text-slate-900' : 'text-slate-300' }}">
                                                {{ $match->status->value === 'completed' || $match->status->value === 'in_progress' ? $match->away_score : '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                                    <span>{{ $match->scheduled_at->format('d M Y &bull; H:i') }} WIB</span>
                                    <span class="truncate max-w-[120px]">{{ $match->court }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </main>
</div>
</x-layouts.app>
