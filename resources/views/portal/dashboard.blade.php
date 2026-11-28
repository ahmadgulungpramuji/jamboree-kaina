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
                        <span class="font-semibold tracking-tight text-slate-900 block leading-tight">Portal Pendaftar</span>
                        <span class="text-xs text-slate-500 font-medium">{{ $school->name }}</span>
                    </div>
                </a>
            </div>
            <div class="flex items-center space-x-4">
                <div class="text-right hidden sm:block">
                    <span class="text-xs font-semibold text-slate-900 block">{{ auth()->user()?->name }}</span>
                    <span class="text-[11px] text-slate-500">{{ $tournament->name }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-slate-600 hover:text-rose-600 px-3 py-1.5 rounded-lg border border-slate-200 hover:border-rose-200 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- Main Container --}}
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">
        {{-- Flash Messages --}}
        @if (session()->has('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-sm flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if (session()->has('error'))
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-800 text-sm flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        {{-- Top School & Status Card --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-medium {{ $registration->status->color() === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($registration->status->color() === 'warning' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-700 border border-slate-200') }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $registration->status->color() === 'success' ? 'bg-emerald-500' : ($registration->status->color() === 'warning' ? 'bg-amber-500' : 'bg-slate-400') }}"></span>
                        {{ $registration->status->label() }}
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 mt-2">{{ $school->name }}</h1>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1">
                        {{ $school->city ?? 'Jawa Barat' }} &bull; Jenjang: {{ !empty($school->level_flags) ? strtoupper(implode('/', $school->level_flags)) : 'Umum' }} &bull; 
                        Jalur: <span class="font-medium text-slate-700">{{ $registration->entry_path->label() }}</span>
                    </p>
                </div>

                {{-- Deadlines Info --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="p-3 rounded-xl border border-slate-100 bg-slate-50/70 text-right">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Tenggat LOI</span>
                        <span class="text-xs font-bold text-slate-800">{{ $tournament->loi_deadline ? $tournament->loi_deadline->format('d M Y') : '14 Des 2026' }}</span>
                    </div>
                    <div class="p-3 rounded-xl border border-slate-100 bg-slate-50/70 text-right">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Tenggat Roster</span>
                        <span class="text-xs font-bold text-slate-800">{{ $tournament->roster_deadline ? $tournament->roster_deadline->format('d M Y') : '10 Jan 2027' }}</span>
                    </div>
                </div>
            </div>

            {{-- Stepper Tabs --}}
            <div class="mt-8 border-t border-slate-100 pt-6">
                <nav class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-4">
                    <button wire:click="setTab('loi')" type="button" class="flex flex-col items-start p-3 sm:p-4 rounded-xl border transition text-left {{ $activeTab === 'loi' ? 'border-orange-500 bg-orange-50/50 shadow-sm' : 'border-slate-100 bg-slate-50/50 hover:bg-slate-50' }}">
                        <span class="text-[11px] font-semibold uppercase tracking-wider {{ $activeTab === 'loi' ? 'text-orange-600' : 'text-slate-400' }}">Tahap 1</span>
                        <span class="font-semibold text-xs sm:text-sm text-slate-900 mt-0.5">Konfirmasi LOI & Layanan</span>
                        <span class="text-[11px] text-slate-500 mt-1">{{ count($selectedCategories) }} kategori dipilih</span>
                    </button>

                    <button wire:click="setTab('roster')" type="button" class="flex flex-col items-start p-3 sm:p-4 rounded-xl border transition text-left {{ $activeTab === 'roster' ? 'border-orange-500 bg-orange-50/50 shadow-sm' : 'border-slate-100 bg-slate-50/50 hover:bg-slate-50' }}">
                        <span class="text-[11px] font-semibold uppercase tracking-wider {{ $activeTab === 'roster' ? 'text-orange-600' : 'text-slate-400' }}">Tahap 2</span>
                        <span class="font-semibold text-xs sm:text-sm text-slate-900 mt-0.5">Susunan Roster Tim</span>
                        <span class="text-[11px] text-slate-500 mt-1">{{ $registration->teams->count() }} tim terdaftar</span>
                    </button>

                    <button wire:click="setTab('documents')" type="button" class="flex flex-col items-start p-3 sm:p-4 rounded-xl border transition text-left {{ $activeTab === 'documents' ? 'border-orange-500 bg-orange-50/50 shadow-sm' : 'border-slate-100 bg-slate-50/50 hover:bg-slate-50' }}">
                        <span class="text-[11px] font-semibold uppercase tracking-wider {{ $activeTab === 'documents' ? 'text-orange-600' : 'text-slate-400' }}">Tahap 3</span>
                        <span class="font-semibold text-xs sm:text-sm text-slate-900 mt-0.5">Berkas Keabsahan</span>
                        <span class="text-[11px] text-slate-500 mt-1">{{ $registration->documents->count() }} dokumen</span>
                    </button>

                    <button wire:click="setTab('summary')" type="button" class="flex flex-col items-start p-3 sm:p-4 rounded-xl border transition text-left {{ $activeTab === 'summary' ? 'border-orange-500 bg-orange-50/50 shadow-sm' : 'border-slate-100 bg-slate-50/50 hover:bg-slate-50' }}">
                        <span class="text-[11px] font-semibold uppercase tracking-wider {{ $activeTab === 'summary' ? 'text-orange-600' : 'text-slate-400' }}">Tahap 4</span>
                        <span class="font-semibold text-xs sm:text-sm text-slate-900 mt-0.5">Ringkasan & Biaya</span>
                        <span class="text-[11px] text-slate-500 mt-1">Rp {{ number_format($pricing['final_total'], 0, ',', '.') }}</span>
                    </button>
                </nav>
            </div>
        </div>

        {{-- TAB CONTENT 1: LOI & LAYANAN --}}
        @if ($activeTab === 'loi')
            <div class="space-y-6">
                <form wire:submit="submitLoiAction" class="space-y-6">
                    {{-- Kategori Tim --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                        <div class="border-b border-slate-100 pb-4 mb-6">
                            <h2 class="text-lg font-bold text-slate-900">1. Pemilihan Kategori Keikutsertaan Tim</h2>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pilih kategori tim yang akan dikirimkan oleh {{ $school->name }}. Biaya pendaftaran dan kuota tertera pada masing-masing kategori.</p>
                            @error('selectedCategories')
                                <p class="text-xs text-rose-600 font-medium mt-2">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($categories as $cat)
                                @php
                                    $isSelected = in_array($cat->id, $selectedCategories);
                                @endphp
                                <label class="relative flex flex-col p-5 rounded-xl border cursor-pointer transition select-none {{ $isSelected ? 'border-orange-500 bg-orange-50/30 ring-1 ring-orange-500' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <span class="text-xs font-semibold px-2 py-0.5 rounded-md {{ $cat->gender->value === 'male' ? 'bg-blue-50 text-blue-700' : 'bg-rose-50 text-rose-700' }}">
                                                {{ $cat->level->label() }} {{ $cat->gender->label() }}
                                            </span>
                                            <h3 class="font-bold text-slate-900 mt-2 text-base">{{ $cat->display_name }}</h3>
                                        </div>
                                        <input type="checkbox" wire:model.live="selectedCategories" value="{{ $cat->id }}" class="h-5 w-5 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                    </div>

                                    <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                                        <span class="text-slate-500">Biaya Tim:</span>
                                        <span class="font-bold text-slate-900">Rp {{ number_format($cat->fee, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500">
                                        <span>Kuota Peserta:</span>
                                        <span>{{ $cat->quota }} tim</span>
                                    </div>
                                    <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500">
                                        <span>Pemain per Tim:</span>
                                        <span>{{ $cat->min_players }}–{{ $cat->max_players }} orang</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Data Kontak Manajer Tim --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                        <div class="border-b border-slate-100 pb-4 mb-6">
                            <h2 class="text-lg font-bold text-slate-900">2. Data Penanggung Jawab / Manajer Tim</h2>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">Kontak resmi yang akan dihubungi oleh panitia pelaksana mengenai jadwal, technical meeting, dan verifikasi.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Nama Manajer / Penanggung Jawab</label>
                                <input type="text" wire:model="manager_name" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500" placeholder="Nama lengkap">
                                @error('manager_name') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Nomor HP / WhatsApp Aktif</label>
                                <input type="text" wire:model="manager_phone" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500" placeholder="08xxxxxxxxxx">
                                @error('manager_phone') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email Resmi</label>
                                <input type="email" wire:model="manager_email" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500" placeholder="email@sekolah.sch.id">
                                @error('manager_email') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="mt-5">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Catatan Tambahan (Opsional)</label>
                            <textarea wire:model="notes" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500" placeholder="Kebutuhan khusus atau catatan untuk panitia pelaksana"></textarea>
                            @error('notes') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    {{-- Paket Layanan Tambahan (Opsional) --}}
                    @if ($servicePackages->isNotEmpty())
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                            <div class="border-b border-slate-100 pb-4 mb-6">
                                <h2 class="text-lg font-bold text-slate-900">3. Paket Layanan Kontingen (Opsional)</h2>
                                <p class="text-xs sm:text-sm text-slate-500 mt-1">Fasilitas akomodasi hotel rekanan resmi, shuttle transportasi lokal, dan konsumsi harian.</p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                @foreach ($servicePackages as $package)
                                    <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/40 flex flex-col justify-between">
                                        <div>
                                            <span class="text-[11px] font-semibold text-orange-700 bg-orange-100/70 px-2 py-0.5 rounded">
                                                {{ $package->type->label() }}
                                            </span>
                                            <h4 class="font-bold text-slate-900 mt-2 text-sm">{{ $package->name }}</h4>
                                            <p class="text-xs text-slate-500 mt-1">{{ $package->description }}</p>
                                            <div class="mt-3 text-xs font-bold text-slate-900">
                                                Rp {{ number_format($package->unit_price, 0, ',', '.') }} <span class="font-normal text-slate-500">/ {{ $package->unit }}</span>
                                            </div>
                                        </div>

                                        <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-center justify-between">
                                            <label class="text-xs font-medium text-slate-600">Jumlah dipesan:</label>
                                            <input type="number" min="0" wire:model="selectedServices.{{ $package->id }}" class="w-20 px-2.5 py-1.5 rounded-lg border border-slate-300 text-sm text-center" placeholder="0">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-medium text-sm transition shadow-sm">
                            Simpan & Lanjutkan ke Pengisian Roster &rarr;
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- TAB CONTENT 2: TIM & ROSTER --}}
        @if ($activeTab === 'roster')
            <div class="space-y-6">
                @if ($registration->teams->isEmpty())
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center">
                        <h3 class="font-bold text-amber-900 text-base">Belum ada tim yang dipilih</h3>
                        <p class="text-xs sm:text-sm text-amber-700 mt-1">Silakan pilih kategori tim pada Tahap 1 (Konfirmasi LOI) terlebih dahulu.</p>
                        <button wire:click="setTab('loi')" type="button" class="mt-4 px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-semibold">
                            Ke Tahap LOI
                        </button>
                    </div>
                @else
                    {{-- Team Selector Bar --}}
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider mr-2">Pilih Tim:</span>
                        @foreach ($registration->teams as $team)
                            <button wire:click="selectTeam({{ $team->id }})" type="button" class="px-4 py-2 rounded-xl text-xs font-semibold transition border {{ $selectedTeamId === $team->id ? 'bg-orange-600 border-orange-600 text-white shadow-sm' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                                {{ $team->category->getDisplayNameAttribute() }}
                                <span class="ml-1.5 px-1.5 py-0.5 rounded text-[10px] {{ $selectedTeamId === $team->id ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $team->players->count() }}/{{ $team->category->max_players }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    @if ($selectedTeam)
                        {{-- Active Team Header & Status Card --}}
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-xl font-bold text-slate-900">{{ $selectedTeam->category->getDisplayNameAttribute() }}</h2>
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $selectedTeam->status->color() === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ $selectedTeam->status->label() }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    Batas usia: {{ $selectedTeam->category->min_birth_date ? $selectedTeam->category->min_birth_date->format('d/m/Y') : '-' }} s/d {{ $selectedTeam->category->max_birth_date ? $selectedTeam->category->max_birth_date->format('d/m/Y') : '-' }} &bull;
                                    Ketentuan kelayakan: <span class="font-medium text-slate-700">{{ $selectedTeam->category->eligibility_strictness->label() }}</span>
                                </p>
                            </div>

                            <div class="flex items-center gap-3">
                                @if ($selectedTeam->players->isNotEmpty())
                                    <a href="{{ route('teams.roster_pdf', $selectedTeam) }}" target="_blank" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        Cetak Form Roster PDF
                                    </a>
                                @endif

                                @if ($selectedTeam->status === \App\Enums\TeamStatus::DRAFT)
                                    <button wire:click="submitRosterAction({{ $selectedTeam->id }})" type="button" class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm transition">
                                        Kunci & Serahkan Roster
                                    </button>
                                @else
                                    <span class="text-xs text-slate-500 italic">Roster tim telah diserahkan</span>
                                @endif
                            </div>
                        </div>

                        {{-- Validation errors for team submit --}}
                        @if ($errors->has('players') || $errors->has('officials') || $errors->has('jersey_number') || $errors->has('nisn') || $errors->has('eligibility'))
                            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                                @error('players') <div>&bull; {{ $message }}</div> @enderror
                                @error('officials') <div>&bull; {{ $message }}</div> @enderror
                                @error('jersey_number') <div>&bull; {{ $message }}</div> @enderror
                                @error('nisn') <div>&bull; {{ $message }}</div> @enderror
                                @error('eligibility') <div>&bull; {{ $message }}</div> @enderror
                            </div>
                        @endif

                        {{-- Players Section --}}
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-6">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Susunan Pemain (Roster)</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Minimal {{ $selectedTeam->category->min_players }}, maksimal {{ $selectedTeam->category->max_players }} pemain.</p>
                                </div>
                                <span class="text-xs font-bold px-2.5 py-1 rounded-lg {{ $selectedTeam->players->count() >= $selectedTeam->category->min_players ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                    {{ $selectedTeam->players->count() }} / {{ $selectedTeam->category->max_players }} Pemain
                                </span>
                            </div>

                            {{-- Players Table --}}
                            @if ($selectedTeam->players->isEmpty())
                                <div class="text-center py-8 border border-dashed border-slate-200 rounded-xl bg-slate-50/50">
                                    <p class="text-xs text-slate-500">Belum ada pemain di tim ini. Tambahkan pemain melalui formulir di bawah.</p>
                                </div>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs border-collapse">
                                        <thead>
                                            <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider font-semibold">
                                                <th class="py-3 px-3">No.</th>
                                                <th class="py-3 px-3">Nama Pemain</th>
                                                <th class="py-3 px-3">NISN</th>
                                                <th class="py-3 px-3">TTL</th>
                                                <th class="py-3 px-3">Kelas</th>
                                                <th class="py-3 px-3">Posisi</th>
                                                <th class="py-3 px-3">Status Pinjam</th>
                                                <th class="py-3 px-3">Dokumen</th>
                                                <th class="py-3 px-3 text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($selectedTeam->players as $p)
                                                <tr class="hover:bg-slate-50/70 transition">
                                                    <td class="py-3 px-3 font-bold text-slate-900">#{{ $p->jersey_number }}</td>
                                                    <td class="py-3 px-3 font-semibold text-slate-800">{{ $p->full_name }}</td>
                                                    <td class="py-3 px-3 text-slate-600">{{ $p->nisn }}</td>
                                                    <td class="py-3 px-3 text-slate-600">{{ $p->birth_place }}, {{ $p->birth_date->format('d/m/Y') }}</td>
                                                    <td class="py-3 px-3 text-slate-600">{{ $p->grade }}</td>
                                                    <td class="py-3 px-3 text-slate-600">{{ $p->position?->label() ?? '-' }}</td>
                                                    <td class="py-3 px-3">
                                                        @if ($p->is_loan_player)
                                                            <span class="px-2 py-0.5 rounded text-[10px] bg-purple-50 text-purple-700 border border-purple-200">Pinjam</span>
                                                        @else
                                                            <span class="text-slate-400">-</span>
                                                        @endif
                                                    </td>
                                                    <td class="py-3 px-3">
                                                        <span class="text-[11px] font-medium text-slate-600">{{ $p->documents->count() }} berkas</span>
                                                    </td>
                                                    <td class="py-3 px-3 text-right">
                                                        @if ($selectedTeam->status === \App\Enums\TeamStatus::DRAFT)
                                                            <button wire:click="deletePlayer({{ $p->id }})" type="button" class="text-rose-600 hover:text-rose-800 font-medium">
                                                                Hapus
                                                            </button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            {{-- Add Player Form (Only in Draft) --}}
                            @if ($selectedTeam->status === \App\Enums\TeamStatus::DRAFT)
                                <div class="mt-8 pt-6 border-t border-slate-100 bg-slate-50/60 p-5 rounded-xl border border-slate-200/60">
                                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-3">Tambah Pemain Baru</h4>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                                            <input type="text" wire:model="player_full_name" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs" placeholder="Nama lengkap">
                                            @error('player_full_name') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">NISN (10 Digit)</label>
                                            <input type="text" wire:model="player_nisn" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs" placeholder="00xxxxxxxx">
                                            @error('player_nisn') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tempat Lahir</label>
                                            <input type="text" wire:model="player_birth_place" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs" placeholder="Kota lahir">
                                            @error('player_birth_place') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tanggal Lahir</label>
                                            <input type="date" wire:model="player_birth_date" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs">
                                            @error('player_birth_date') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kelas</label>
                                            <input type="text" wire:model="player_grade" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs" placeholder="Mis. 10 SMA">
                                            @error('player_grade') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nomor Punggung (0-99)</label>
                                            <input type="number" min="0" max="99" wire:model="player_jersey_number" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs" placeholder="Nomor">
                                            @error('player_jersey_number') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Posisi</label>
                                            <select wire:model="player_position" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs">
                                                <option value="">Pilih Posisi</option>
                                                @foreach (App\Enums\PlayerPosition::cases() as $pos)
                                                    <option value="{{ $pos->value }}">{{ $pos->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="flex items-center mt-6">
                                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                                <input type="checkbox" wire:model="player_is_loan" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                                <span class="text-xs text-slate-700">Pemain Pinjaman</span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="mt-4 flex justify-end">
                                        <button wire:click="addPlayer" type="button" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                                            + Tambahkan Pemain ke Roster
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Officials Section --}}
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-6">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Ofisial Tim (Pelatih & Manajer)</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Maksimal {{ $selectedTeam->category->max_officials }} ofisial per tim.</p>
                                </div>
                                <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $selectedTeam->officials->count() }} / {{ $selectedTeam->category->max_officials }} Ofisial
                                </span>
                            </div>

                            @if ($selectedTeam->officials->isEmpty())
                                <div class="text-center py-6 border border-dashed border-slate-200 rounded-xl bg-slate-50/50">
                                    <p class="text-xs text-slate-500">Belum ada ofisial di tim ini.</p>
                                </div>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs border-collapse">
                                        <thead>
                                            <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider font-semibold">
                                                <th class="py-3 px-3">Peran</th>
                                                <th class="py-3 px-3">Nama Lengkap</th>
                                                <th class="py-3 px-3">Nomor HP</th>
                                                <th class="py-3 px-3">Lisensi Kepelatihan</th>
                                                <th class="py-3 px-3 text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($selectedTeam->officials as $off)
                                                <tr class="hover:bg-slate-50/70 transition">
                                                    <td class="py-3 px-3 font-semibold text-slate-800">{{ $off->role->label() }}</td>
                                                    <td class="py-3 px-3 text-slate-700">{{ $off->full_name }}</td>
                                                    <td class="py-3 px-3 text-slate-600">{{ $off->phone }}</td>
                                                    <td class="py-3 px-3 text-slate-600">{{ $off->license ?? '-' }}</td>
                                                    <td class="py-3 px-3 text-right">
                                                        @if ($selectedTeam->status === \App\Enums\TeamStatus::DRAFT)
                                                            <button wire:click="deleteOfficial({{ $off->id }})" type="button" class="text-rose-600 hover:text-rose-800 font-medium">
                                                                Hapus
                                                            </button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            {{-- Add Official Form --}}
                            @if ($selectedTeam->status === \App\Enums\TeamStatus::DRAFT)
                                <div class="mt-8 pt-6 border-t border-slate-100 bg-slate-50/60 p-5 rounded-xl border border-slate-200/60">
                                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-3">Tambah Ofisial Baru</h4>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Peran</label>
                                            <select wire:model="official_role" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs">
                                                @foreach (App\Enums\OfficialRole::cases() as $role)
                                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                                            <input type="text" wire:model="official_name" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs" placeholder="Nama ofisial">
                                            @error('official_name') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nomor HP</label>
                                            <input type="text" wire:model="official_phone" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs" placeholder="08xxxxxxxxxx">
                                            @error('official_phone') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Lisensi (Opsional)</label>
                                            <input type="text" wire:model="official_license" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs" placeholder="Lisensi B / C">
                                        </div>
                                    </div>
                                    <div class="mt-4 flex justify-end">
                                        <button wire:click="addOfficial" type="button" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                                            + Tambahkan Ofisial
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                @endif
            </div>
        @endif

        {{-- TAB CONTENT 3: BERKAS KEABSAHAN --}}
        @if ($activeTab === 'documents')
            <div class="space-y-6">
                {{-- Upload Document Box --}}
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                    <div class="border-b border-slate-100 pb-4 mb-6">
                        <h2 class="text-lg font-bold text-slate-900">Unggah Berkas Privat</h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">
                            Sesuai UU Perlindungan Data Pribadi (UU PDP), seluruh berkas identitas disimpan pada storage privat terenkripsi dan hanya dapat diakses oleh panitia pelaksana terverifikasi.
                        </p>
                    </div>

                    <form wire:submit="uploadDocumentAction" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Berkas</label>
                                <select wire:model.live="uploadTargetType" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                                    <option value="player">Pemain</option>
                                    <option value="team">Tim</option>
                                    <option value="registration">Pendaftaran Sekolah (LOI)</option>
                                </select>
                            </div>

                            @if ($uploadTargetType === 'player')
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Pemain</label>
                                    <select wire:model="uploadTargetId" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                                        <option value="">Pilih Pemain...</option>
                                        @foreach ($registration->teams as $t)
                                            <optgroup label="{{ $t->category->getDisplayNameAttribute() }}">
                                                @foreach ($t->players as $pl)
                                                    <option value="{{ $pl->id }}">#{{ $pl->jersey_number }} - {{ $pl->full_name }} ({{ $pl->nisn }})</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    @error('uploadTargetId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                                </div>
                            @elseif ($uploadTargetType === 'team')
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Tim</label>
                                    <select wire:model="uploadTargetId" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                                        <option value="">Pilih Tim...</option>
                                        @foreach ($registration->teams as $t)
                                            <option value="{{ $t->id }}">{{ $t->category->getDisplayNameAttribute() }}</option>
                                        @endforeach
                                    </select>
                                    @error('uploadTargetId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                                </div>
                            @else
                                <input type="hidden" wire:model="uploadTargetId" value="{{ $registration->id }}">
                            @endif

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Dokumen</label>
                                <select wire:model="uploadDocType" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                                    @foreach (App\Enums\DocumentType::cases() as $type)
                                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih File (PDF/JPG/PNG, Max 5MB)</label>
                                <input type="file" wire:model="uploadFile" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100">
                                @error('uploadFile') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm transition">
                                Unggah Berkas Sekarang
                            </button>
                        </div>
                    </form>
                </div>

                {{-- List of Uploaded Documents --}}
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                    <h3 class="text-base font-bold text-slate-900 mb-4">Daftar Berkas Terunggah</h3>
                    
                    @php
                        // Collect all documents for this registration, its teams, and players
                        $allDocs = collect();
                        $allDocs = $allDocs->merge($registration->documents);
                        foreach ($registration->teams as $tm) {
                            $allDocs = $allDocs->merge($tm->documents);
                            foreach ($tm->players as $pl) {
                                $allDocs = $allDocs->merge($pl->documents);
                            }
                        }
                    @endphp

                    @if ($allDocs->isEmpty())
                        <div class="text-center py-8 border border-dashed border-slate-200 rounded-xl bg-slate-50/50">
                            <p class="text-xs text-slate-500">Belum ada berkas yang diunggah.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider font-semibold">
                                        <th class="py-3 px-3">Tipe Dokumen</th>
                                        <th class="py-3 px-3">Pemilik / Target</th>
                                        <th class="py-3 px-3">Nama Berkas</th>
                                        <th class="py-3 px-3">Ukuran</th>
                                        <th class="py-3 px-3">Status Verifikasi</th>
                                        <th class="py-3 px-3">Catatan Panitia</th>
                                        <th class="py-3 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($allDocs as $doc)
                                        <tr class="hover:bg-slate-50/70 transition">
                                            <td class="py-3 px-3 font-semibold text-slate-800">{{ $doc->type->label() }}</td>
                                            <td class="py-3 px-3 text-slate-600">
                                                @if ($doc->documentable instanceof \App\Models\Player)
                                                    {{ $doc->documentable->full_name }} ({{ $doc->documentable->team->category->display_name }})
                                                @elseif ($doc->documentable instanceof \App\Models\Team)
                                                    Tim {{ $doc->documentable->category->display_name }}
                                                @else
                                                    Surat LOI Sekolah
                                                @endif
                                            </td>
                                            <td class="py-3 px-3 text-slate-700 font-mono">{{ $doc->original_name }}</td>
                                            <td class="py-3 px-3 text-slate-500">{{ round($doc->size / 1024, 1) }} KB</td>
                                            <td class="py-3 px-3">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $doc->status->color() === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($doc->status->color() === 'danger' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                                    {{ $doc->status->label() }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-3 text-slate-600">
                                                {{ $doc->review_note ?? '-' }}
                                            </td>
                                            <td class="py-3 px-3 text-right space-x-2">
                                                <a href="{{ route('documents.download', $doc) }}" class="text-orange-600 hover:text-orange-800 font-medium">
                                                    Unduh
                                                </a>
                                                @if ($doc->status !== App\Enums\VerificationStatus::APPROVED)
                                                    <button wire:click="deleteDocumentAction({{ $doc->id }})" type="button" class="text-rose-600 hover:text-rose-800 font-medium">
                                                        Hapus
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- TAB CONTENT 4: RINGKASAN & BIAYA --}}
        @if ($activeTab === 'summary')
            <div class="space-y-6">
                @php
                    $invoice = $registration->latestInvoice;
                @endphp

                @if ($invoice)
                    {{-- Invoice Status Box --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-6 border-b border-slate-100 gap-4">
                            <div>
                                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Faktur Tagihan Resmi</span>
                                <div class="flex items-center gap-3 mt-1">
                                    <h2 class="text-2xl font-bold font-mono text-slate-900">{{ $invoice->invoice_number }}</h2>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $invoice->status->color() === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($invoice->status->color() === 'info' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                        {{ $invoice->status->label() }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    Diterbitkan pada {{ $invoice->issued_at->format('d F Y') }} &bull; Batas bayar: <span class="font-medium text-slate-800">{{ $invoice->due_at ? $invoice->due_at->format('d F Y') : '-' }}</span>
                                </p>
                            </div>

                            <div class="flex items-center gap-3">
                                <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm transition inline-flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Unduh Invoice PDF
                                </a>
                            </div>
                        </div>

                        {{-- Snapshot Items Table --}}
                        <div class="overflow-x-auto my-6">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider font-semibold">
                                        <th class="py-3 px-3">Deskripsi Item</th>
                                        <th class="py-3 px-3">Harga Satuan</th>
                                        <th class="py-3 px-3 text-center">Jumlah</th>
                                        <th class="py-3 px-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($invoice->items as $item)
                                        <tr>
                                            <td class="py-3 px-3 font-semibold text-slate-900">{{ $item->description }}</td>
                                            <td class="py-3 px-3 text-slate-600">
                                                @if ($item->unit_price < 0)
                                                    - Rp {{ number_format(abs($item->unit_price), 0, ',', '.') }}
                                                @else
                                                    Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                                @endif
                                            </td>
                                            <td class="py-3 px-3 text-center text-slate-600">{{ $item->quantity }}</td>
                                            <td class="py-3 px-3 text-right font-bold {{ $item->subtotal < 0 ? 'text-emerald-700' : 'text-slate-900' }}">
                                                @if ($item->subtotal < 0)
                                                    - Rp {{ number_format(abs($item->subtotal), 0, ',', '.') }}
                                                @else
                                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Total Calculation and Bank Account --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-slate-100">
                            <div>
                                @if ($invoice->paymentAccount)
                                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 text-xs">
                                        <span class="font-bold text-slate-900 block mb-1">REKENING TRANSFER RESMI PANITIA:</span>
                                        <div class="mt-2 text-slate-700 space-y-1">
                                            <div>Bank: <strong>{{ $invoice->paymentAccount->bank_name }}</strong></div>
                                            <div>No. Rekening: <strong class="text-sm font-mono text-orange-600">{{ $invoice->paymentAccount->account_number }}</strong></div>
                                            <div>Atas Nama: <strong>{{ $invoice->paymentAccount->account_holder }}</strong></div>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-2 text-xs">
                                <div class="flex justify-between text-slate-600">
                                    <span>Subtotal:</span>
                                    <span class="font-medium">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</span>
                                </div>
                                @if ($invoice->discount_total > 0)
                                    <div class="flex justify-between text-emerald-700">
                                        <span>Potongan Diskon:</span>
                                        <span>- Rp {{ number_format($invoice->discount_total, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                <div class="border-t border-slate-200 pt-2 flex justify-between font-bold text-sm text-slate-900">
                                    <span>Total Tagihan:</span>
                                    <span class="text-orange-600">Rp {{ number_format($invoice->final_amount, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between text-slate-600">
                                    <span>Jumlah Telah Diverifikasi:</span>
                                    <span class="font-bold text-emerald-700">Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between font-bold text-xs {{ max(0, $invoice->final_amount - $invoice->paid_amount) > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    <span>Sisa Tagihan:</span>
                                    <span>Rp {{ number_format(max(0, $invoice->final_amount - $invoice->paid_amount), 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Form Upload Bukti Pembayaran (If Not Fully Paid) --}}
                    @if ($invoice->status !== \App\Enums\InvoiceStatus::PAID)
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                            <div class="border-b border-slate-100 pb-4 mb-6">
                                <h3 class="text-base font-bold text-slate-900">Konfirmasi Pembayaran / Unggah Bukti Transfer</h3>
                                <p class="text-xs text-slate-500 mt-1">
                                    Setelah melakukan transfer, silakan lengkapi informasi pembayaran dan unggah struk/bukti transfer bank di bawah ini untuk diverifikasi bendahara panitia.
                                </p>
                            </div>

                            <form wire:submit="uploadPaymentProofAction" class="space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nominal Transfer (Rp)</label>
                                        <input type="number" wire:model="payment_amount" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs" placeholder="Mis. 1500000">
                                        @error('payment_amount') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Bank Pengirim</label>
                                        <input type="text" wire:model="payment_sender_bank" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs" placeholder="BCA / Mandiri / BNI">
                                        @error('payment_sender_bank') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nama Pemilik Rekening</label>
                                        <input type="text" wire:model="payment_sender_name" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs" placeholder="Nama di rekening pengirim">
                                        @error('payment_sender_name') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Foto Bukti Transfer (PDF/JPG/PNG)</label>
                                        <input type="file" wire:model="paymentProof" class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700">
                                        @error('paymentProof') <span class="text-[11px] text-rose-600">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                <div class="flex justify-end pt-2">
                                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm transition">
                                        Kirim Bukti Pembayaran
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif

                    {{-- Tabel Riwayat Pembayaran --}}
                    @if ($invoice->payments->isNotEmpty())
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                            <h3 class="text-base font-bold text-slate-900 mb-4">Riwayat Pembayaran & Verifikasi Transfer</h3>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider font-semibold">
                                            <th class="py-3 px-3">Tanggal Unggah</th>
                                            <th class="py-3 px-3">Nominal Transfer</th>
                                            <th class="py-3 px-3">Bank & Pengirim</th>
                                            <th class="py-3 px-3">Status Verifikasi</th>
                                            <th class="py-3 px-3">Catatan Bendahara</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($invoice->payments as $pay)
                                            <tr>
                                                <td class="py-3 px-3 text-slate-600">{{ $pay->paid_at->format('d/m/Y H:i') }}</td>
                                                <td class="py-3 px-3 font-bold text-slate-900">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                                                <td class="py-3 px-3 text-slate-700">{{ $pay->sender_bank }} a.n. {{ $pay->sender_name }}</td>
                                                <td class="py-3 px-3">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $pay->status->color() === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($pay->status->color() === 'danger' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                                                        {{ $pay->status->label() }}
                                                    </span>
                                                </td>
                                                <td class="py-3 px-3 text-slate-500">{{ $pay->rejection_note ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                @else
                    {{-- Proyeksi Simulasi Jika Invoice Belum Terbit --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                        <div class="border-b border-slate-100 pb-4 mb-6">
                            <h2 class="text-lg font-bold text-slate-900">Estimasi Tagihan Pendaftaran</h2>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                                Perhitungan biaya sementara berdasarkan kategori tim yang dipilih. Invoice resmi akan diterbitkan oleh panitia pelaksana.
                            </p>
                        </div>

                        {{-- Tim yang didaftarkan --}}
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Rincian Tim Kontingen</h3>
                        <div class="overflow-x-auto mb-6">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider font-semibold">
                                        <th class="py-3 px-3">Kategori</th>
                                        <th class="py-3 px-3">Biaya Satuan</th>
                                        <th class="py-3 px-3">Jumlah Tim</th>
                                        <th class="py-3 px-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($pricing['items'] as $item)
                                        <tr>
                                            <td class="py-3 px-3 font-semibold text-slate-900">{{ $item['category_name'] }}</td>
                                            <td class="py-3 px-3 text-slate-600">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</td>
                                            <td class="py-3 px-3 text-slate-600">{{ $item['count'] }} tim</td>
                                            <td class="py-3 px-3 text-right font-bold text-slate-900">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-4 text-center text-slate-400">Belum ada tim yang didaftarkan.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Diskon & Total --}}
                        <div class="p-5 rounded-xl border border-slate-100 bg-slate-50/70 max-w-md ml-auto space-y-2 text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal Biaya Tim:</span>
                                <span class="font-medium">Rp {{ number_format($pricing['subtotal'], 0, ',', '.') }}</span>
                            </div>

                            @if (!empty($pricing['discounts']))
                                @foreach ($pricing['discounts'] as $disc)
                                    <div class="flex justify-between text-emerald-700">
                                        <span>Potongan Diskon ({{ $disc['name'] }}):</span>
                                        <span>- Rp {{ number_format($disc['amount'], 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            @endif

                            <div class="border-t border-slate-200 pt-2 flex justify-between font-bold text-sm text-slate-900">
                                <span>Estimasi Total:</span>
                                <span class="text-orange-600">Rp {{ number_format($pricing['final_total'], 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="mt-8 border-t border-slate-100 pt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div class="text-xs text-amber-700 bg-amber-50 px-3 py-2 rounded-lg border border-amber-200">
                                Status: Menunggu konfirmasi penerbitan faktur tagihan resmi oleh bendahara panitia.
                            </div>
                            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                                Cetak Estimasi
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </main>
</div>
