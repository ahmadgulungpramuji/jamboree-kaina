@php
    $selectedServicesCount = collect($selectedServices)->filter(fn ($qty) => (int) $qty > 0)->count();

    $maleCategories = $categories->filter(fn ($cat) => $cat->gender === \App\Enums\Gender::PUTRA);
    $femaleCategories = $categories->filter(fn ($cat) => $cat->gender === \App\Enums\Gender::PUTRI);
    $genderGroups = [
        [
            'title' => 'Kategori Putra',
            'subtitle' => 'Pilih kategori tim putra yang akan diikuti sekolah Anda.',
            'tone' => 'info',
            'items' => $maleCategories,
        ],
        [
            'title' => 'Kategori Putri',
            'subtitle' => 'Pilih kategori tim putri yang akan diikuti sekolah Anda.',
            'tone' => 'accent',
            'items' => $femaleCategories,
        ],
    ];

    $levels = [
        ['key' => 'sd', 'label' => 'SD / Sederajat', 'model' => 'estimated_players_sd'],
        ['key' => 'smp', 'label' => 'SMP / Sederajat', 'model' => 'estimated_players_smp'],
        ['key' => 'sma', 'label' => 'SMA / Sederajat', 'model' => 'estimated_players_sma'],
    ];

    $categoryMeta = $categories->mapWithKeys(fn ($cat) => [
        (int) $cat->id => [
            'id' => (int) $cat->id,
            'name' => $cat->display_name,
            'level' => $cat->level->value,
            'levelLabel' => $cat->level->label(),
            'gender' => $cat->gender->value,
            'fee' => (int) $cat->fee,
            'minPlayers' => (int) $cat->min_players,
            'maxPlayers' => (int) $cat->max_players,
        ],
    ])->all();
@endphp

<form
    wire:submit="submitLoiAction"
    x-data="{
        selected: $wire.entangle('selectedCategories'),
        sd: $wire.entangle('estimated_players_sd'),
        smp: $wire.entangle('estimated_players_smp'),
        sma: $wire.entangle('estimated_players_sma'),
        delegation: $wire.entangle('total_delegation'),
        categoryMeta: @js($categoryMeta),
        discountRules: @js($discountRules ?? []),
        playerModalOpen: false,
        modalCatId: null,
        modalCatName: '',
        modalLevelKey: 'sd',
        modalLevelLabel: '',
        modalMinPlayers: 5,
        modalMaxPlayers: 12,
        toInt(val) {
            const n = parseInt(val, 10);
            return Number.isFinite(n) && n > 0 ? n : 0;
        },
        clamp(val, min, max) {
            if (val === '' || val === null || val === undefined) return null;
            const n = parseInt(String(val).replace(/\D/g, ''), 10);
            if (!Number.isFinite(n)) return null;
            return Math.min(max, Math.max(min, n));
        },
        step(field, delta, max = 99) {
            const next = Math.min(max, Math.max(0, this.toInt(this[field]) + delta));
            this[field] = next === 0 ? null : next;
        },
        isSelected(id) {
            return (this.selected || []).map(Number).includes(Number(id));
        },
        groupCount(ids) {
            return ids.filter((id) => this.isSelected(id)).length;
        },
        isLevelActive(levelKey) {
            return (this.selected || []).some((id) => this.categoryMeta[Number(id)]?.level === levelKey);
        },
        get activeLevelCount() {
            return ['sd', 'smp', 'sma'].filter((k) => this.isLevelActive(k)).length;
        },
        toggleCategory(id) {
            const numId = Number(id);
            const list = (this.selected || []).map(Number);
            if (list.includes(numId)) {
                this.selected = list.filter((item) => item !== numId);
                return;
            }
            this.selected = [...list, numId];
            const meta = this.categoryMeta[numId];
            if (meta) {
                this.openPlayerModal(meta.level, meta.levelLabel, meta.name, meta.minPlayers, meta.maxPlayers, numId);
            }
        },
        openPlayerModal(levelKey, levelLabel, catName = '', minPlayers = 5, maxPlayers = 12, catId = null) {
            this.modalCatId = catId;
            this.modalCatName = catName || levelLabel;
            this.modalLevelKey = levelKey;
            this.modalLevelLabel = levelLabel;
            this.modalMinPlayers = minPlayers;
            this.modalMaxPlayers = maxPlayers;
            this.playerModalOpen = true;
        },
        cancelModalSelection() {
            if (this.modalCatId !== null) {
                const targetId = Number(this.modalCatId);
                this.selected = (this.selected || []).map(Number).filter((item) => item !== targetId);
            }
            this.playerModalOpen = false;
        },
        get quickPresets() {
            return [...new Set([this.modalMinPlayers, 10, this.modalMaxPlayers])]
                .filter((n) => Number.isFinite(n) && n > 0 && n <= 99)
                .sort((a, b) => a - b);
        },
        get totalTeams() {
            return (this.selected || []).length;
        },
        get totalAthletes() {
            let sum = 0;
            if (this.isLevelActive('sd')) sum += this.toInt(this.sd);
            if (this.isLevelActive('smp')) sum += this.toInt(this.smp);
            if (this.isLevelActive('sma')) sum += this.toInt(this.sma);
            return sum;
        },
        get livePricing() {
            const fees = (this.selected || [])
                .map((id) => this.categoryMeta[Number(id)]?.fee ?? 0)
                .filter((fee) => fee > 0);
            const subtotal = fees.reduce((acc, fee) => acc + fee, 0);
            const totalTeams = fees.length;
            let discountTotal = 0;

            for (const rule of this.discountRules) {
                if (totalTeams < rule.min_teams) continue;
                let amount = 0;
                if (rule.applies_to === 'second_team_onward') {
                    const applicable = fees.slice(1);
                    const sum = applicable.reduce((acc, f) => acc + f, 0);
                    amount = rule.type === 'percent'
                        ? Math.round((sum * rule.value) / 100)
                        : rule.value * applicable.length;
                } else {
                    amount = rule.type === 'percent'
                        ? Math.round((subtotal * rule.value) / 100)
                        : rule.value * totalTeams;
                }
                amount = Math.min(amount, Math.max(0, subtotal - discountTotal));
                if (amount > 0) {
                    discountTotal += amount;
                    if (!rule.stackable) break;
                }
            }

            return {
                total_teams: totalTeams,
                subtotal,
                discount_total: discountTotal,
                final_total: Math.max(0, subtotal - discountTotal),
            };
        },
        formatRp(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        }
    }"
    x-on:keydown.escape.window="playerModalOpen = false"
    class="space-y-6"
>
    {{-- Banner + PDF Download if LOI already saved --}}
    @if ($completionStats['loi_done'])
        <section class="surface-card rounded-[20px] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-emerald-500/25 bg-emerald-500/5">
            <div class="flex items-start sm:items-center gap-3">
                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-ink">Formulir Konfirmasi Keikutsertaan (LOI) Tersimpan</h2>
                    <p class="text-xs text-ink-muted">Unduh template PDF resmi Bagian 6.1 yang sudah terisi dengan data sekolah Anda.</p>
                </div>
            </div>
            <a href="{{ route('registrations.loi_pdf', $registration) }}" target="_blank" class="btn-secondary text-xs px-4 shrink-0">
                <svg class="w-4 h-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Unduh PDF LOI (6.1)
            </a>
        </section>
    @endif

    {{-- Section 1: 6.1 Identitas Sekolah & Penanggung Jawab --}}
    <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-5">
        <div class="border-b border-line pb-4">
            <span class="text-[11px] font-bold uppercase tracking-wider text-accent block">Bagian 6.1 &middot; Letter of Intent</span>
            <h2 class="text-base sm:text-lg font-bold text-ink mt-0.5">1. Identitas Sekolah &amp; Penanggung Jawab</h2>
            <p class="text-xs sm:text-sm text-ink-muted mt-1">
                Isi data sekolah Anda secara lengkap. Data ini akan otomatis dicetak pada Formulir Konfirmasi Keikutsertaan (LOI).
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label for="loi_school_name" class="block text-xs font-semibold text-ink mb-1.5">Nama Sekolah / Yayasan <span class="text-rose-500">*</span></label>
                <input id="loi_school_name" type="text" wire:model="school_name" class="input-field" placeholder="Contoh: SMA Negeri 1 Indramayu">
                @error('school_name') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="md:col-span-2">
                <label for="loi_school_address" class="block text-xs font-semibold text-ink mb-1.5">Alamat Lengkap Sekolah <span class="text-rose-500">*</span></label>
                <textarea id="loi_school_address" wire:model="school_address" rows="2" class="input-field" placeholder="Jalan, nomor, kecamatan, kode pos"></textarea>
                @error('school_address') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="loi_school_city" class="block text-xs font-semibold text-ink mb-1.5">Kota / Kabupaten <span class="text-rose-500">*</span></label>
                <input id="loi_school_city" type="text" wire:model="school_city" class="input-field" placeholder="Contoh: Kab. Indramayu">
                @error('school_city') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="loi_school_province" class="block text-xs font-semibold text-ink mb-1.5">Provinsi <span class="text-rose-500">*</span></label>
                <input id="loi_school_province" type="text" wire:model="school_province" class="input-field" placeholder="Contoh: Jawa Barat">
                @error('school_province') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="loi_principal_name" class="block text-xs font-semibold text-ink mb-1.5">Nama Kepala Sekolah <span class="text-rose-500">*</span></label>
                <input id="loi_principal_name" type="text" wire:model="principal_name" class="input-field" placeholder="Nama lengkap beserta gelar">
                @error('principal_name') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="loi_principal_nip" class="block text-xs font-semibold text-ink mb-1.5">NIP / NIK Kepala Sekolah (Opsional)</label>
                <input id="loi_principal_nip" type="text" wire:model="principal_nip" class="input-field" placeholder="Untuk kolom tanda tangan LOI">
                @error('principal_nip') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="loi_manager_name" class="block text-xs font-semibold text-ink mb-1.5">Nama Manajer / PIC Tim <span class="text-rose-500">*</span></label>
                <input id="loi_manager_name" type="text" wire:model="manager_name" class="input-field" placeholder="Nama lengkap manajer atau pelatih">
                @error('manager_name') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="loi_manager_phone" class="block text-xs font-semibold text-ink mb-1.5">Nomor WhatsApp Aktif <span class="text-rose-500">*</span></label>
                    <input id="loi_manager_phone" type="tel" inputmode="tel" wire:model="manager_phone" class="input-field" placeholder="08xxxxxxxxxx">
                    @error('manager_phone') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="loi_manager_email" class="block text-xs font-semibold text-ink mb-1.5">Email Aktif <span class="text-rose-500">*</span></label>
                    <input id="loi_manager_email" type="email" wire:model="manager_email" class="input-field" placeholder="email@sekolah.sch.id">
                    @error('manager_email') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>
    </section>

    {{-- Section 2: Kategori Tim yang Diikuti (Instant Alpine Cards + Interactive Player Modal) --}}
    <section class="surface-card rounded-[20px] p-4 sm:p-7 space-y-5">
        <div class="border-b border-line pb-4">
            <h2 class="text-base sm:text-lg font-bold text-ink">2. Kategori Tim yang Diikuti</h2>
            <p class="text-xs sm:text-sm text-ink-muted mt-1">
                Pilih satu atau lebih kategori putra dan putri secara terpisah. Saat kategori dipilih, Anda dapat langsung mengisi perkiraan jumlah pemain.
            </p>
            @error('selectedCategories')
                <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-2">{{ $message }}</p>
            @enderror
        </div>

        {{-- Kartu Kategori Dipisah Putra & Putri --}}
        <div class="space-y-6">
            @foreach ($genderGroups as $group)
                @if ($group['items']->isNotEmpty())
                    @php
                        $groupIds = $group['items']->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                    @endphp
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge :tone="$group['tone']">{{ $group['title'] }}</x-ui.badge>
                                <span class="text-xs text-ink-muted">{{ $group['subtitle'] }}</span>
                            </div>
                            <span
                                class="text-xs font-semibold tabular-nums"
                                :class="groupCount(@js($groupIds)) > 0 ? 'text-accent' : 'text-ink-subtle'"
                                x-text="groupCount(@js($groupIds)) > 0 ? groupCount(@js($groupIds)) + ' kategori dipilih' : 'Belum ada yang dipilih'"
                            ></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-3.5">
                            @foreach ($group['items'] as $cat)
                                <button
                                    type="button"
                                    @click="toggleCategory({{ $cat->id }})"
                                    :aria-pressed="isSelected({{ $cat->id }})"
                                    :class="isSelected({{ $cat->id }}) ? 'border-accent bg-accent-soft ring-1 ring-accent' : 'border-line bg-surface hover:border-line-strong'"
                                    class="pressable relative flex flex-col justify-between p-4 sm:p-5 rounded-2xl border cursor-pointer select-none text-left transition min-h-[44px]"
                                >
                                    <div class="w-full">
                                        <div class="flex items-start justify-between gap-3">
                                            <x-ui.badge :tone="$group['tone']">
                                                {{ $cat->level->label() }} {{ $cat->gender->label() }}
                                            </x-ui.badge>

                                            <span
                                                :class="isSelected({{ $cat->id }}) ? 'bg-accent border-accent text-accent-fg' : 'border-line-strong bg-surface-muted text-transparent'"
                                                class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border transition"
                                                aria-hidden="true"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </span>
                                        </div>

                                        <h3 class="text-base font-extrabold text-ink mt-3">{{ $cat->display_name }}</h3>
                                    </div>

                                    <div class="w-full mt-4 pt-3.5 border-t border-line space-y-1.5 text-xs">
                                        <div class="flex items-center justify-between">
                                            <span class="text-ink-muted">Biaya pendaftaran</span>
                                            <span class="font-extrabold text-ink tabular-nums">Rp {{ number_format($cat->fee, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="flex items-center justify-between text-ink-muted">
                                            <span>Kuota &amp; pemain</span>
                                            <span class="tabular-nums">{{ $cat->quota }} tim &middot; {{ $cat->min_players }}–{{ $cat->max_players }} org</span>
                                        </div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- Perkiraan Jumlah Pemain per Jenjang (Aktif sesuai kategori yang dipilih) --}}
        <div class="pt-4 border-t border-line space-y-3">
            <div>
                <h3 class="text-sm font-bold text-ink">Perkiraan Jumlah Atlet per Jenjang</h3>
                <p class="text-xs text-ink-muted mt-0.5" x-show="activeLevelCount > 0" x-cloak>
                    Hanya jenjang dari kategori yang dipilih yang ditampilkan. Ketuk tombol ubah atau atur langsung di bawah.
                </p>
                <p class="text-xs text-ink-muted mt-0.5" x-show="activeLevelCount === 0">
                    Pilih minimal satu kategori di atas untuk mengisi perkiraan jumlah atlet.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3" x-show="activeLevelCount > 0" x-cloak>
                @foreach ($levels as $lvl)
                    @php $alpineKey = $lvl['key']; @endphp
                    <div
                        x-show="isLevelActive('{{ $alpineKey }}')"
                        x-transition.opacity.duration.150ms
                        class="rounded-2xl border border-line bg-surface-muted/35 p-3.5 flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <span class="text-xs sm:text-sm font-bold text-ink block truncate">{{ $lvl['label'] }}</span>
                            <button
                                type="button"
                                @click="openPlayerModal('{{ $alpineKey }}', @js($lvl['label']))"
                                class="text-[11px] font-semibold text-accent hover:underline mt-0.5"
                            >
                                Buka modal atur jumlah
                            </button>
                        </div>
                        <div class="inline-flex items-center rounded-xl border border-line-strong bg-surface p-1 gap-1 shrink-0">
                            <button
                                type="button"
                                @click="step('{{ $alpineKey }}', -1, 99)"
                                :disabled="toInt({{ $alpineKey }}) <= 0"
                                aria-label="Kurangi perkiraan pemain {{ $lvl['label'] }}"
                                class="pressable inline-flex h-10 w-10 items-center justify-center rounded-lg bg-surface-muted/60 border border-line text-ink font-bold text-base transition disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                            >&minus;</button>
                            <input
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                :value="{{ $alpineKey }} ?? ''"
                                @input="{{ $alpineKey }} = clamp($event.target.value, 0, 99); $event.target.value = {{ $alpineKey }} ?? ''"
                                placeholder="0"
                                aria-label="Perkiraan jumlah pemain {{ $lvl['label'] }}"
                                class="w-11 h-10 rounded-lg border border-line bg-surface text-center text-sm font-bold text-ink tabular-nums focus:outline-none focus:border-accent"
                            />
                            <button
                                type="button"
                                @click="step('{{ $alpineKey }}', 1, 99)"
                                :disabled="toInt({{ $alpineKey }}) >= 99"
                                aria-label="Tambah perkiraan pemain {{ $lvl['label'] }}"
                                class="pressable inline-flex h-10 w-10 items-center justify-center rounded-lg bg-surface-muted/60 border border-line text-ink font-bold text-base transition disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                            >+</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Summary Footer Bar --}}
        <div class="rounded-2xl border border-line bg-surface-muted/50 p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs sm:text-sm">
                <span class="font-semibold text-ink-muted">
                    Total Tim: <strong class="text-accent font-extrabold tabular-nums" x-text="totalTeams">{{ count($selectedCategories) }}</strong> Tim
                </span>
                <span class="font-semibold text-ink-muted">
                    Perkiraan Atlet: <strong class="text-ink font-extrabold tabular-nums" x-text="totalAthletes">0</strong> Atlet
                </span>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-3">
                <span class="text-xs font-semibold text-ink-muted">Total Rombongan</span>
                <div class="inline-flex items-center gap-1.5">
                    <div class="inline-flex items-center rounded-xl border border-line-strong bg-surface p-1 gap-1">
                        <button
                            type="button"
                            @click="step('delegation', -1, 500)"
                            :disabled="toInt(delegation) <= 0"
                            aria-label="Kurangi total rombongan"
                            class="pressable inline-flex h-11 w-11 items-center justify-center rounded-lg bg-surface-muted/60 border border-line text-ink font-bold text-base transition disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                        >&minus;</button>
                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            :value="delegation ?? ''"
                            @input="delegation = clamp($event.target.value, 0, 500); $event.target.value = delegation ?? ''"
                            :placeholder="totalAthletes > 0 ? totalAthletes : '0'"
                            aria-label="Total rombongan"
                            class="w-14 h-11 rounded-lg border border-line bg-surface text-center text-sm font-bold text-ink tabular-nums focus:outline-none focus:border-accent"
                        />
                        <button
                            type="button"
                            @click="step('delegation', 1, 500)"
                            :disabled="toInt(delegation) >= 500"
                            aria-label="Tambah total rombongan"
                            class="pressable inline-flex h-11 w-11 items-center justify-center rounded-lg bg-surface-muted/60 border border-line text-ink font-bold text-base transition disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                        >+</button>
                    </div>
                    <span class="text-xs font-medium text-ink-muted w-8">Org</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Modal Interaktif Input Perkiraan Jumlah Pemain (Mobile Bottom Sheet / Desktop Dialog) --}}
    <div
        x-show="playerModalOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="player-count-modal-title"
    >
        <div
            x-show="playerModalOpen"
            x-transition:enter="sheet-backdrop ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="sheet-backdrop ease-out duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="playerModalOpen = false"
            class="fixed inset-0 bg-black/50 backdrop-blur-[2px]"
            aria-hidden="true"
        ></div>

        <div
            x-show="playerModalOpen"
            x-transition:enter="sheet-panel"
            x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="sheet-panel"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
            @click.stop
            class="relative z-10 w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-t-[24px] sm:rounded-[20px] bg-surface border border-line-strong pb-[calc(1.25rem+env(safe-area-inset-bottom,0px))] sm:pb-6"
        >
            {{-- Mobile Grabber Handle --}}
            <div class="sm:hidden flex justify-center pt-3 pb-1">
                <span class="h-1 w-10 rounded-full bg-line-strong" aria-hidden="true"></span>
            </div>

            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-6">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-accent block" x-text="modalLevelLabel"></span>
                    <h3 id="player-count-modal-title" class="text-base sm:text-lg font-bold tracking-tight text-ink mt-0.5" x-text="'Perkiraan Pemain · ' + modalCatName"></h3>
                    <p class="mt-0.5 text-xs text-ink-muted" x-text="'Ketentuan tim: ' + modalMinPlayers + '–' + modalMaxPlayers + ' pemain per tim (opsional untuk PDF LOI).'"></p>
                </div>
                <button
                    type="button"
                    @click="playerModalOpen = false"
                    aria-label="Tutup modal jumlah pemain"
                    class="pressable inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-ink-muted hover:bg-surface-muted hover:text-ink"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="px-5 pt-5 sm:px-6 space-y-5">
                {{-- Stepper Besar Ramah Ponsel --}}
                <div class="rounded-2xl border border-line bg-surface-muted/40 p-4 flex flex-col items-center gap-3">
                    <span class="text-xs font-semibold text-ink-muted" x-text="'Total Perkiraan Atlet (' + modalLevelLabel + ')'"></span>
                    <div class="inline-flex items-center rounded-2xl border border-line-strong bg-surface p-1.5 gap-2">
                        <button
                            type="button"
                            @click="step(modalLevelKey, -1, 99)"
                            :disabled="toInt($data[modalLevelKey]) <= 0"
                            aria-label="Kurangi perkiraan pemain"
                            class="pressable inline-flex h-12 w-12 items-center justify-center rounded-xl bg-surface-muted/70 border border-line text-ink font-bold text-xl transition disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                        >&minus;</button>
                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            :value="$data[modalLevelKey] ?? ''"
                            @input="$data[modalLevelKey] = clamp($event.target.value, 0, 99); $event.target.value = $data[modalLevelKey] ?? ''"
                            placeholder="0"
                            aria-label="Input perkiraan jumlah pemain"
                            class="w-20 h-12 rounded-xl border border-line bg-surface text-center text-xl font-extrabold text-ink tabular-nums focus:outline-none focus:border-accent"
                        />
                        <button
                            type="button"
                            @click="step(modalLevelKey, 1, 99)"
                            :disabled="toInt($data[modalLevelKey]) >= 99"
                            aria-label="Tambah perkiraan pemain"
                            class="pressable inline-flex h-12 w-12 items-center justify-center rounded-xl bg-surface-muted/70 border border-line text-ink font-bold text-xl transition disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                        >+</button>
                    </div>

                    {{-- Quick Pick Chips --}}
                    <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                        <span class="text-[11px] text-ink-subtle">Pilih cepat:</span>
                        <template x-for="preset in quickPresets" :key="preset">
                            <button
                                type="button"
                                @click="$data[modalLevelKey] = preset"
                                :class="toInt($data[modalLevelKey]) === preset ? 'border-accent bg-accent text-accent-fg' : 'border-line-strong bg-surface text-ink-muted hover:text-ink'"
                                class="pressable px-3 py-1.5 rounded-xl border text-xs font-bold tabular-nums transition min-h-[36px]"
                                x-text="preset + ' Atlet'"
                            ></button>
                        </template>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-2.5 pt-2 border-t border-line">
                    <button
                        type="button"
                        x-show="modalCatId !== null"
                        @click="cancelModalSelection()"
                        class="btn-secondary w-full sm:w-auto text-xs px-4 py-2.5 justify-center text-rose-600 dark:text-rose-400"
                    >
                        Batalkan Pilihan
                    </button>
                    <button
                        type="button"
                        @click="playerModalOpen = false"
                        class="btn-primary w-full sm:w-auto text-xs px-6 py-2.5 justify-center sm:ml-auto"
                    >
                        Simpan Jumlah
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Section 3: Pilihan Layanan Kontingen Luar Daerah (Dropdown Trigger -> Modal, Tanpa Harga) --}}
    @if ($servicePackages->isNotEmpty())
        <section class="surface-card rounded-[20px] p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-ink">3. Pilihan Layanan Kontingen Luar Daerah</h2>
                        <x-ui.badge tone="{{ $selectedServicesCount > 0 ? 'accent' : 'neutral' }}">
                            {{ $selectedServicesCount > 0 ? $selectedServicesCount . ' dipilih' : 'Opsional' }}
                        </x-ui.badge>
                    </div>
                    <p class="text-xs text-ink-muted">
                        Kebutuhan hotel rekanan, koordinasi shuttle lokal, atau paket konsumsi harian kontingen (jika diperlukan).
                    </p>
                </div>

                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-sheet', { detail: { name: 'contingency-services' } }))"
                    class="btn-secondary text-xs px-4 shrink-0 justify-between sm:justify-center gap-2"
                >
                    <span>Pilih Layanan Kontingen</span>
                    <svg class="w-4 h-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>
            </div>

            @if ($selectedServicesCount > 0)
                <div class="mt-4 pt-3.5 border-t border-line flex flex-wrap gap-2">
                    @foreach ($servicePackages as $pkg)
                        @php $qty = (int) ($selectedServices[$pkg->id] ?? 0); @endphp
                        @if ($qty > 0)
                            <span class="inline-flex items-center gap-1.5 rounded-xl bg-accent-soft border border-accent-border px-3 py-1.5 text-xs font-semibold text-ink">
                                <svg class="w-3.5 h-3.5 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ $pkg->name }}
                                @if ($pkg->type === \App\Enums\ServiceType::HOTEL && $qty > 1)
                                    <span class="text-ink-muted tabular-nums">({{ $qty }} kamar)</span>
                                @endif
                            </span>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Modal Pilihan Layanan Kontingen Luar Daerah (Tanpa Harga) --}}
        <x-ui.sheet-modal
            name="contingency-services"
            title="Pilihan Layanan Kontingen Luar Daerah"
            subtitle="Bersifat opsional. Centang layanan yang dibutuhkan kontingen sekolah Anda."
        >
            <div class="space-y-3">
                @foreach ($servicePackages as $package)
                    @php
                        $qty = (int) ($selectedServices[$package->id] ?? 0);
                        $isChecked = $qty > 0;
                    @endphp
                    <div class="rounded-2xl border p-4 transition {{ $isChecked ? 'border-accent bg-accent-soft/50' : 'border-line bg-surface-muted/40' }}">
                        <label class="flex items-start gap-3 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                wire:click="toggleService({{ $package->id }})"
                                @checked($isChecked)
                                class="sr-only"
                            />
                            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-md border transition {{ $isChecked ? 'bg-accent border-accent text-accent-fg' : 'border-line-strong bg-surface text-transparent' }}">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-ink">{{ $package->name }}</span>
                                </div>
                                @if ($package->description)
                                    <p class="text-xs text-ink-muted mt-1 leading-relaxed">{{ $package->description }}</p>
                                @endif
                            </div>
                        </label>

                        @if ($isChecked && $package->type === \App\Enums\ServiceType::HOTEL)
                            <div class="mt-3 pt-3 border-t border-line flex items-center justify-between gap-3 pl-8">
                                <span class="text-xs font-semibold text-ink-muted">Perkiraan kebutuhan kamar</span>
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="decrementService({{ $package->id }})"
                                        class="pressable inline-flex h-8 w-8 items-center justify-center rounded-lg border border-line-strong bg-surface text-ink font-bold text-sm"
                                    >&minus;</button>
                                    <input
                                        type="number"
                                        min="1"
                                        max="99"
                                        inputmode="numeric"
                                        wire:model.live="selectedServices.{{ $package->id }}"
                                        class="w-12 h-8 rounded-lg border border-line bg-surface text-center text-xs font-bold text-ink tabular-nums"
                                    />
                                    <button
                                        type="button"
                                        wire:click="incrementService({{ $package->id }})"
                                        class="pressable inline-flex h-8 w-8 items-center justify-center rounded-lg border border-line-strong bg-surface text-ink font-bold text-sm"
                                    >+</button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach

                <div class="pt-3 border-t border-line flex justify-end">
                    <button type="button" @click="open = false" class="btn-primary text-xs px-5">
                        Selesai
                    </button>
                </div>
            </div>
        </x-ui.sheet-modal>
    @endif

    {{-- Live Fee Estimator & Submit Bar --}}
    <section class="surface-card rounded-[20px] p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-accent-border">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                <span class="font-semibold text-ink tabular-nums" x-text="livePricing.total_teams + ' tim dipilih'">{{ $livePricing['total_teams'] }} tim dipilih</span>
                <span x-show="livePricing.discount_total > 0" x-cloak>
                    <x-ui.badge tone="success">
                        <span x-text="'Hemat ' + formatRp(livePricing.discount_total)"></span>
                    </x-ui.badge>
                </span>
            </div>
            <p class="text-lg sm:text-2xl font-extrabold text-ink tabular-nums">
                Estimasi Biaya Pendaftaran: <span class="text-accent" x-text="formatRp(livePricing.final_total)">Rp {{ number_format($livePricing['final_total'], 0, ',', '.') }}</span>
            </p>
        </div>

        <button type="submit" class="btn-primary w-full sm:w-auto px-6 py-3 text-sm shrink-0 justify-center">
            Simpan &amp; Lanjut ke Roster &rarr;
        </button>
    </section>
</form>
