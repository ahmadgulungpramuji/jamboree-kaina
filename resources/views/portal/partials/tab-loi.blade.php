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
            'maxTeams' => max(1, (int) ($cat->max_teams_per_school ?: 2)),
        ],
    ])->all();
@endphp

<form
    wire:submit="submitLoiAction"
    x-data="{
        selected: $wire.entangle('selectedCategories'),
        teamCounts: $wire.entangle('categoryTeamCounts'),
        teamPlayers: $wire.entangle('teamEstimatedPlayers'),
        delegation: $wire.entangle('total_delegation'),
        categoryMeta: @js($categoryMeta),
        discountRules: @js($discountRules ?? []),
        playerModalOpen: false,
        modalCatId: null,
        modalSlotIdx: 0,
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
        getTeamCount(catId) {
            const map = this.teamCounts || {};
            const n = parseInt(map[catId] ?? map[String(catId)] ?? 0, 10);
            return Number.isFinite(n) && n > 0 ? n : 0;
        },
        setTeamCount(catId, count) {
            const numId = Number(catId);
            const maxTeams = this.categoryMeta[numId]?.maxTeams ?? 2;
            const nextCount = Math.min(maxTeams, Math.max(0, parseInt(count, 10) || 0));
            this.teamCounts = {
                ...(this.teamCounts || {}),
                [numId]: nextCount,
            };
            const list = (this.selected || []).map(Number);
            if (nextCount > 0 && !list.includes(numId)) {
                this.selected = [...list, numId];
            } else if (nextCount === 0 && list.includes(numId)) {
                this.selected = list.filter((item) => item !== numId);
            }
            return nextCount;
        },
        stepTeamCount(catId, delta) {
            const numId = Number(catId);
            const prev = this.getTeamCount(numId);
            const next = this.setTeamCount(numId, prev + delta);
            if (delta > 0 && next > prev) {
                const meta = this.categoryMeta[numId];
                if (meta) {
                    const slotLabel = next > 1 ? meta.name + ' · Tim ' + String.fromCharCode(65 + next - 1) : meta.name;
                    this.openPlayerModal(meta.level, meta.levelLabel, slotLabel, meta.minPlayers, meta.maxPlayers, numId, next - 1);
                }
            }
        },
        getSlotMax(catId) {
            const numId = Number(catId);
            const max = parseInt(this.categoryMeta[numId]?.maxPlayers ?? 99, 10);
            return Number.isFinite(max) && max > 0 ? Math.min(99, max) : 99;
        },
        getSlotMin(catId) {
            const numId = Number(catId);
            const min = parseInt(this.categoryMeta[numId]?.minPlayers ?? 0, 10);
            return Number.isFinite(min) && min > 0 ? min : 0;
        },
        getSlotPlayers(catId, slotIdx = 0) {
            if (catId === null || catId === undefined) return null;
            const catMap = (this.teamPlayers || {})[catId] ?? (this.teamPlayers || {})[String(catId)] ?? {};
            const val = catMap[slotIdx] ?? catMap[String(slotIdx)] ?? null;
            return val === '' ? null : val;
        },
        setSlotPlayers(catId, slotIdx, val) {
            if (catId === null || catId === undefined) return;
            const numId = Number(catId);
            if (val !== null && val !== '' && val !== undefined) {
                const numeric = parseInt(val, 10);
                val = Number.isFinite(numeric) ? Math.min(this.getSlotMax(numId), Math.max(0, numeric)) : null;
                if (val === 0) val = null;
            }
            const prevCatMap = (this.teamPlayers || {})[numId] ?? (this.teamPlayers || {})[String(numId)] ?? {};
            this.teamPlayers = {
                ...(this.teamPlayers || {}),
                [numId]: {
                    ...prevCatMap,
                    [Number(slotIdx)]: val,
                },
            };
        },
        stepSlot(catId, slotIdx, delta, max = null) {
            const limit = max ?? this.getSlotMax(catId);
            const next = Math.min(limit, Math.max(0, this.toInt(this.getSlotPlayers(catId, slotIdx)) + delta));
            this.setSlotPlayers(catId, slotIdx, next === 0 ? null : next);
        },
        step(field, delta, max = 99) {
            const next = Math.min(max, Math.max(0, this.toInt(this[field]) + delta));
            this[field] = next === 0 ? null : next;
        },
        isSelected(id) {
            return this.getTeamCount(id) > 0;
        },
        groupCount(ids) {
            return ids.reduce((sum, id) => sum + this.getTeamCount(id), 0);
        },
        toggleCategory(id) {
            const numId = Number(id);
            if (this.getTeamCount(numId) > 0) {
                this.setTeamCount(numId, 0);
                return;
            }
            this.setTeamCount(numId, 1);
            const meta = this.categoryMeta[numId];
            if (meta) {
                this.openPlayerModal(meta.level, meta.levelLabel, meta.name, meta.minPlayers, meta.maxPlayers, numId, 0);
            }
        },
        openPlayerModal(levelKey, levelLabel, catName = '', minPlayers = 5, maxPlayers = 12, catId = null, slotIdx = 0) {
            this.modalCatId = catId;
            this.modalSlotIdx = slotIdx;
            this.modalCatName = catName || levelLabel;
            this.modalLevelKey = levelKey;
            this.modalLevelLabel = levelLabel;
            this.modalMinPlayers = minPlayers;
            const normalizedMax = parseInt(maxPlayers, 10);
            this.modalMaxPlayers = Number.isFinite(normalizedMax) && normalizedMax > 0 ? Math.min(99, normalizedMax) : 99;
            this.playerModalOpen = true;
        },
        cancelModalSelection() {
            if (this.modalCatId !== null) {
                const targetId = Number(this.modalCatId);
                const current = this.getTeamCount(targetId);
                if (this.modalSlotIdx === current - 1) {
                    this.setTeamCount(targetId, Math.max(0, current - 1));
                }
            }
            this.playerModalOpen = false;
        },
        get quickPresets() {
            return [...new Set([this.modalMinPlayers, 10, this.modalMaxPlayers])]
                .filter((n) => Number.isFinite(n) && n > 0 && n <= 99 && n <= this.modalMaxPlayers)
                .sort((a, b) => a - b);
        },
        get totalTeams() {
            return Object.keys(this.categoryMeta).reduce((sum, id) => sum + this.getTeamCount(id), 0);
        },
        get totalAthletes() {
            let sum = 0;
            for (const id of Object.keys(this.categoryMeta)) {
                const cnt = this.getTeamCount(id);
                for (let i = 0; i < cnt; i++) {
                    sum += this.toInt(this.getSlotPlayers(id, i));
                }
            }
            return sum;
        },
        get livePricing() {
            const fees = [];
            for (const id of Object.keys(this.categoryMeta)) {
                const cnt = this.getTeamCount(id);
                const fee = this.categoryMeta[Number(id)]?.fee ?? 0;
                if (fee > 0) {
                    for (let i = 0; i < cnt; i++) {
                        fees.push(fee);
                    }
                }
            }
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

        <div
            class="grid grid-cols-1 md:grid-cols-2 gap-4"
            x-data="{
                apiConfigured: @js($regionApiAvailable),
                searchQuery: '',
                jenisFilter: '',
                searchResults: [],
                searching: false,
                selectingNpsn: null,
                hasSearched: false,
                searchTimer: null,
                provinces: @js($provinceOptions),
                regencies: @js($regencyOptions),
                districts: @js($districtOptions),
                villages: @js($villageOptions),
                loadingRegion: false,
                provCode: $wire.entangle('school_province_code'),
                regCode: $wire.entangle('school_regency_code'),
                distCode: $wire.entangle('school_district_code'),
                vilCode: $wire.entangle('school_village_code'),
                provName: $wire.entangle('school_province'),
                cityName: $wire.entangle('school_city'),
                distName: $wire.entangle('school_district'),
                vilName: $wire.entangle('school_village'),
                postalCode: $wire.entangle('school_postal_code'),
                async init() {
                    if (!this.apiConfigured) return;
                    if (this.provinces.length === 0) {
                        await this.loadProvinces();
                    }
                    if (!this.provCode && this.provName) {
                        const m = this.provinces.find(p => p.name.toLowerCase() === String(this.provName).trim().toLowerCase());
                        if (m) this.provCode = m.id;
                    }
                    if (this.provCode && this.regencies.length === 0) {
                        await this.loadRegencies(this.provCode, false);
                    }
                    if (this.regCode && this.districts.length === 0) {
                        await this.loadDistricts(this.regCode, false);
                    }
                    if (this.distCode && this.villages.length === 0) {
                        await this.loadVillages(this.distCode, false);
                    }
                },
                queueSearch() {
                    clearTimeout(this.searchTimer);
                    const q = this.searchQuery.trim();
                    if (q.length < 3) {
                        this.searchResults = [];
                        this.hasSearched = false;
                        this.searching = false;
                        return;
                    }
                    this.searching = true;
                    this.searchTimer = setTimeout(() => this.runSearch(), 450);
                },
                setJenis(val) {
                    this.jenisFilter = val;
                    if (this.searchQuery.trim().length >= 3) {
                        this.searching = true;
                        this.runSearch();
                    }
                },
                async runSearch() {
                    const q = this.searchQuery.trim();
                    if (q.length < 3) {
                        this.searchResults = [];
                        this.searching = false;
                        return;
                    }
                    try {
                        const params = new URLSearchParams({ q, jenis: this.jenisFilter });
                        const res = await fetch(`{{ route('portal.lookup.schools') }}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const json = await res.json();
                        this.searchResults = Array.isArray(json.data) ? json.data : [];
                        this.hasSearched = true;
                    } catch (e) {
                        this.searchResults = [];
                    } finally {
                        this.searching = false;
                    }
                },
                async pickSchool(item) {
                    this.selectingNpsn = item.npsn;
                    try {
                        await $wire.applySchoolDetail(item);
                        if (item.province_id) await this.loadRegencies(item.province_id, false);
                        if (item.regency_id) await this.loadDistricts(item.regency_id, false);
                        const activeDist = item.district_id || this.distCode;
                        if (activeDist) await this.loadVillages(activeDist, false);
                        this.searchQuery = '';
                        this.searchResults = [];
                        this.hasSearched = false;
                    } finally {
                        this.selectingNpsn = null;
                    }
                },
                async loadProvinces() {
                    const res = await fetch(`{{ route('portal.lookup.provinces') }}`, { headers: { 'Accept': 'application/json' } });
                    const json = await res.json();
                    this.provinces = Array.isArray(json.data) ? json.data : [];
                },
                async onProvinceChange() {
                    const m = this.provinces.find(p => p.id === this.provCode);
                    this.provName = m ? m.name : '';
                    this.regCode = null; this.cityName = ''; this.regencies = [];
                    this.distCode = null; this.distName = ''; this.districts = [];
                    this.vilCode = null; this.vilName = ''; this.villages = [];
                    this.postalCode = null;
                    if (this.provCode) await this.loadRegencies(this.provCode, true);
                },
                async loadRegencies(provId, showLoad = true) {
                    if (showLoad) this.loadingRegion = true;
                    try {
                        const res = await fetch(`{{ route('portal.lookup.regencies') }}?province_id=${encodeURIComponent(provId)}`, { headers: { 'Accept': 'application/json' } });
                        const json = await res.json();
                        this.regencies = Array.isArray(json.data) ? json.data : [];
                    } finally {
                        this.loadingRegion = false;
                    }
                },
                async onRegencyChange() {
                    const m = this.regencies.find(r => r.id === this.regCode);
                    this.cityName = m ? m.name : '';
                    this.distCode = null; this.distName = ''; this.districts = [];
                    this.vilCode = null; this.vilName = ''; this.villages = [];
                    this.postalCode = null;
                    if (this.regCode) await this.loadDistricts(this.regCode, true);
                },
                async loadDistricts(regId, showLoad = true) {
                    if (showLoad) this.loadingRegion = true;
                    try {
                        const res = await fetch(`{{ route('portal.lookup.districts') }}?regency_id=${encodeURIComponent(regId)}`, { headers: { 'Accept': 'application/json' } });
                        const json = await res.json();
                        this.districts = Array.isArray(json.data) ? json.data : [];
                    } finally {
                        this.loadingRegion = false;
                    }
                },
                async onDistrictChange() {
                    const m = this.districts.find(d => d.id === this.distCode);
                    this.distName = m ? m.name : '';
                    this.vilCode = null; this.vilName = ''; this.villages = [];
                    this.postalCode = null;
                    if (this.distCode) await this.loadVillages(this.distCode, true);
                },
                async loadVillages(distId, showLoad = true) {
                    if (showLoad) this.loadingRegion = true;
                    try {
                        const res = await fetch(`{{ route('portal.lookup.villages') }}?district_id=${encodeURIComponent(distId)}`, { headers: { 'Accept': 'application/json' } });
                        const json = await res.json();
                        this.villages = Array.isArray(json.data) ? json.data : [];
                    } finally {
                        this.loadingRegion = false;
                    }
                },
                onVillageChange() {
                    const m = this.villages.find(v => v.id === this.vilCode);
                    this.vilName = m ? m.name : '';
                    if (m && m.postal_code) this.postalCode = m.postal_code;
                }
            }"
        >
            <template x-if="apiConfigured">
                <div class="md:col-span-2 rounded-xl border border-line bg-surface-subtle/60 p-3.5 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="loi_school_search" class="block text-xs font-semibold text-ink">
                            Cari Sekolah Kemendikbud (Opsional &mdash; Isi Otomatis)
                        </label>
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter jenjang sekolah">
                            <template x-for="opt in [{v:'',l:'Semua'},{v:'SD',l:'SD'},{v:'SMP',l:'SMP'},{v:'SMA',l:'SMA'}]" :key="opt.v">
                                <button
                                    type="button"
                                    @click="setJenis(opt.v)"
                                    :class="jenisFilter === opt.v
                                        ? 'bg-accent text-white border-accent shadow-xs'
                                        : 'bg-surface text-ink-muted border-line hover:text-ink hover:border-ink/30'"
                                    class="cursor-pointer px-2.5 py-1 rounded-full text-[11px] font-semibold border transition duration-150 ease-out active:scale-[0.97]"
                                    x-text="opt.l"
                                ></button>
                            </template>
                        </div>
                    </div>

                    <div class="relative">
                        <input
                            id="loi_school_search"
                            type="text"
                            x-model="searchQuery"
                            @input="queueSearch()"
                            class="input-field pr-20"
                            placeholder="SMAN 1 INDRAMAYU"
                        >
                        <div class="absolute inset-y-0 right-3 flex items-center gap-2">
                            <span x-show="searching" class="text-[11px] font-medium text-accent">Mencari...</span>
                            <button
                                type="button"
                                x-show="searchQuery.length > 0 && !searching"
                                @click="searchQuery = ''; searchResults = []; hasSearched = false;"
                                class="cursor-pointer text-[11px] font-medium text-ink-muted hover:text-ink transition-colors"
                            >
                                Bersihkan
                            </button>
                        </div>
                    </div>

                    <p class="text-[11px] text-ink-muted">
                    Ketik minimal 3 huruf nama sekolah atau 8 digit NPSN (mis. SMAN 1 SINDANG)...
                    </p>

                    <div x-show="searchResults.length > 0" class="mt-2 max-h-64 overflow-y-auto rounded-lg border border-line bg-surface divide-y divide-line">
                        <template x-for="item in searchResults" :key="item.npsn">
                            <button
                                type="button"
                                @click="pickSchool(item)"
                                :disabled="selectingNpsn === item.npsn"
                                class="group w-full text-left px-3.5 py-2.5 cursor-pointer hover:bg-surface-subtle/90 active:bg-surface-subtle active:scale-[0.995] focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40 transition duration-150 ease-out flex items-center justify-between gap-3 disabled:opacity-60 disabled:cursor-wait"
                            >
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink group-hover:text-accent transition-colors duration-150 truncate">
                                        <span x-text="item.name"></span>
                                        <span x-show="item.regency_name" class="font-normal text-ink-muted" x-text="' — ' + item.regency_name"></span>
                                    </p>
                                    <p class="text-[11px] text-ink-muted">
                                        NPSN: <span x-text="item.npsn"></span>
                                        <span x-show="item.jenis"> &middot; <span x-text="item.jenis"></span></span>
                                        <span x-show="item.status"> &middot; <span x-text="item.status"></span></span>
                                        <span x-show="item.province_name"> &middot; <span x-text="item.province_name"></span></span>
                                    </p>
                                </div>
                                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-accent bg-accent/10 group-hover:bg-accent group-hover:text-white transition-colors duration-150" x-text="selectingNpsn === item.npsn ? 'Memuat...' : 'Pilih'"></span>
                            </button>
                        </template>
                    </div>

                    <p x-show="hasSearched && !searching && searchResults.length === 0 && searchQuery.trim().length >= 3" class="text-[11px] text-ink-muted pt-1">
                        Tidak ditemukan hasil untuk "<span x-text="searchQuery"></span>". Anda tetap dapat mengisi data sekolah secara manual di bawah.
                    </p>
                </div>
            </template>

            <div>
                <label for="loi_school_name" class="block text-xs font-semibold text-ink mb-1.5">Nama Sekolah / Yayasan <span class="text-rose-500">*</span></label>
                <input id="loi_school_name" type="text" wire:model="school_name" class="input-field" placeholder="Contoh: SMA Negeri 1 Indramayu">
                @error('school_name') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="loi_school_npsn" class="block text-xs font-semibold text-ink mb-1.5">NPSN (Opsional)</label>
                <input id="loi_school_npsn" type="text" wire:model="school_npsn" class="input-field" placeholder="Kosongkan jika gabungan SD/SMP/SMA">
                <span class="text-[11px] text-ink-muted mt-1 block">Kosongkan bila satu yayasan mendaftarkan lebih dari satu jenjang.</span>
                @error('school_npsn') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="md:col-span-2">
                <label for="loi_school_address" class="block text-xs font-semibold text-ink mb-1.5">Alamat Lengkap Sekolah <span class="text-rose-500">*</span></label>
                <textarea id="loi_school_address" wire:model="school_address" rows="2" class="input-field" placeholder="Nama jalan, nomor bangunan, RT/RW"></textarea>
                @error('school_address') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <template x-if="apiConfigured && provinces.length > 0">
                <div class="contents">
                    <div>
                        <label for="loi_school_province_code" class="block text-xs font-semibold text-ink mb-1.5">Provinsi <span class="text-rose-500">*</span></label>
                        <select id="loi_school_province_code" x-model="provCode" @change="onProvinceChange()" class="input-field">
                            <option value="">Pilih Provinsi</option>
                            <template x-for="prov in provinces" :key="prov.id">
                                <option :value="prov.id" x-text="prov.name"></option>
                            </template>
                        </select>
                        @error('school_province') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="loi_school_regency_code" class="block text-xs font-semibold text-ink mb-1.5">Kota / Kabupaten <span class="text-rose-500">*</span></label>
                        <select id="loi_school_regency_code" x-model="regCode" @change="onRegencyChange()" class="input-field" :disabled="regencies.length === 0">
                            <option value="">Pilih Kota / Kabupaten</option>
                            <template x-for="reg in regencies" :key="reg.id">
                                <option :value="reg.id" x-text="reg.name"></option>
                            </template>
                        </select>
                        @error('school_city') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="loi_school_district_code" class="block text-xs font-semibold text-ink mb-1.5">Kecamatan</label>
                        <select id="loi_school_district_code" x-model="distCode" @change="onDistrictChange()" class="input-field" :disabled="districts.length === 0">
                            <option value="">Pilih Kecamatan</option>
                            <template x-for="dist in districts" :key="dist.id">
                                <option :value="dist.id" x-text="dist.name"></option>
                            </template>
                        </select>
                        @error('school_district') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="loi_school_village_code" class="block text-xs font-semibold text-ink mb-1.5">Kelurahan / Desa</label>
                        <select id="loi_school_village_code" x-model="vilCode" @change="onVillageChange()" class="input-field" :disabled="villages.length === 0">
                            <option value="">Pilih Kelurahan / Desa</option>
                            <template x-for="vil in villages" :key="vil.id">
                                <option :value="vil.id" x-text="vil.name"></option>
                            </template>
                        </select>
                        @error('school_village') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="loi_school_postal_code" class="block text-xs font-semibold text-ink mb-1.5">Kode Pos</label>
                        <input id="loi_school_postal_code" type="text" x-model="postalCode" class="input-field" placeholder="Contoh: 45212">
                        @error('school_postal_code') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
            </template>

            <template x-if="!apiConfigured || provinces.length === 0">
                <div class="contents">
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
                        <label for="loi_school_district" class="block text-xs font-semibold text-ink mb-1.5">Kecamatan</label>
                        <input id="loi_school_district" type="text" wire:model="school_district" class="input-field" placeholder="Contoh: Indramayu">
                        @error('school_district') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="loi_school_village" class="block text-xs font-semibold text-ink mb-1.5">Kelurahan / Desa</label>
                        <input id="loi_school_village" type="text" wire:model="school_village" class="input-field" placeholder="Contoh: Karanganyar">
                        @error('school_village') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="loi_school_postal_code_fallback" class="block text-xs font-semibold text-ink mb-1.5">Kode Pos</label>
                        <input id="loi_school_postal_code_fallback" type="text" wire:model="school_postal_code" class="input-field" placeholder="Contoh: 45213">
                        @error('school_postal_code') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
            </template>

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
                                x-text="groupCount(@js($groupIds)) > 0 ? groupCount(@js($groupIds)) + ' tim dipilih' : 'Belum ada yang dipilih'"
                            ></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-3.5">
                            @foreach ($group['items'] as $cat)
                                @php $maxTeams = max(1, (int) ($cat->max_teams_per_school ?: 2)); @endphp
                                <div
                                    role="button"
                                    tabindex="0"
                                    @click="toggleCategory({{ $cat->id }})"
                                    @keydown.enter.prevent="toggleCategory({{ $cat->id }})"
                                    @keydown.space.prevent="toggleCategory({{ $cat->id }})"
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

                                    <div class="w-full mt-4 pt-3.5 border-t border-line space-y-2 text-xs">
                                        <div class="flex items-center justify-between">
                                            <span class="text-ink-muted">Biaya pendaftaran</span>
                                            <span class="font-extrabold text-ink tabular-nums">Rp {{ number_format($cat->fee, 0, ',', '.') }}/tim</span>
                                        </div>
                                        <div class="flex items-center justify-between text-ink-muted">
                                            <span>Kuota &amp; pemain</span>
                                            <span class="tabular-nums">{{ $cat->quota }} tim &middot; {{ $cat->min_players }}–{{ $cat->max_players }} org</span>
                                        </div>
                                        @if ($maxTeams > 1)
                                            <div x-show="isSelected({{ $cat->id }})" x-cloak @click.stop class="pt-2 border-t border-line flex items-center justify-between gap-2">
                                                <span class="font-semibold text-ink">Jumlah tim</span>
                                                <div class="inline-flex items-center rounded-lg border border-line-strong bg-surface p-0.5 gap-1">
                                                    <button
                                                        type="button"
                                                        @click="stepTeamCount({{ $cat->id }}, -1)"
                                                        aria-label="Kurangi jumlah tim {{ $cat->display_name }}"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-md bg-surface-muted/60 text-ink font-bold text-sm hover:bg-surface-muted"
                                                    >&minus;</button>
                                                    <span class="px-1.5 text-xs font-extrabold text-accent tabular-nums" x-text="getTeamCount({{ $cat->id }}) + ' Tim'"></span>
                                                    <button
                                                        type="button"
                                                        @click="stepTeamCount({{ $cat->id }}, 1)"
                                                        :disabled="getTeamCount({{ $cat->id }}) >= {{ $maxTeams }}"
                                                        aria-label="Tambah jumlah tim {{ $cat->display_name }}"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-md bg-surface-muted/60 text-ink font-bold text-sm disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                                                    >+</button>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- Perkiraan Jumlah Pemain per Kategori (Aktif sesuai kategori yang dipilih) --}}
        <div class="pt-4 border-t border-line space-y-3">
            <div>
                <h3 class="text-sm font-bold text-ink">Perkiraan Jumlah Atlet per Kategori Tim</h3>
                <p class="text-xs text-ink-muted mt-0.5" x-show="totalTeams > 0" x-cloak>
                    Setiap kategori tim memiliki perkiraan jumlah atlet masing-masing. Ketuk tombol ubah atau atur langsung di bawah.
                </p>
                <p class="text-xs text-ink-muted mt-0.5" x-show="totalTeams === 0">
                    Pilih minimal satu kategori di atas untuk mengisi perkiraan jumlah atlet.
                </p>
                @error('teamEstimatedPlayers')
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-2">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3" x-show="totalTeams > 0" x-cloak>
                @foreach ($categories as $cat)
                    <template x-for="slotIdx in Array.from({ length: getTeamCount({{ $cat->id }}) }, (_, i) => i)" :key="'slot-' + {{ $cat->id }} + '-' + slotIdx">
                        <div
                            class="rounded-2xl border border-line bg-surface-muted/35 p-3.5 flex flex-col justify-between gap-3"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <span
                                    class="text-xs sm:text-sm font-bold text-ink leading-snug"
                                    x-text="@js($cat->display_name)"
                                ></span>
                                <span
                                    x-show="getTeamCount({{ $cat->id }}) > 1"
                                    x-cloak
                                    class="inline-flex items-center rounded-md bg-accent-soft border border-accent-border px-2 py-0.5 text-[11px] font-extrabold text-accent shrink-0"
                                    x-text="'Tim ' + String.fromCharCode(65 + slotIdx)"
                                ></span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <button
                                    type="button"
                                    @click="openPlayerModal('{{ $cat->level->value }}', @js($cat->level->label()), getTeamCount({{ $cat->id }}) > 1 ? @js($cat->display_name) + ' · Tim ' + String.fromCharCode(65 + slotIdx) : @js($cat->display_name), {{ (int) $cat->min_players }}, {{ (int) $cat->max_players }}, {{ $cat->id }}, slotIdx)"
                                    class="text-[11px] font-semibold text-accent hover:underline text-left"
                                >
                                    Buka modal atur jumlah
                                </button>
                                <div class="inline-flex items-center rounded-xl border border-line-strong bg-surface p-1 gap-1 shrink-0">
                                    <button
                                        type="button"
                                        @click="stepSlot({{ $cat->id }}, slotIdx, -1, getSlotMax({{ $cat->id }}))"
                                        :disabled="toInt(getSlotPlayers({{ $cat->id }}, slotIdx)) <= 0"
                                        aria-label="Kurangi perkiraan pemain"
                                        class="pressable inline-flex h-10 w-10 items-center justify-center rounded-lg bg-surface-muted/60 border border-line text-ink font-bold text-base transition disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                                    >&minus;</button>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        :value="getSlotPlayers({{ $cat->id }}, slotIdx) ?? ''"
                                        @input="const max = getSlotMax({{ $cat->id }}); const v = clamp($event.target.value, 0, max); setSlotPlayers({{ $cat->id }}, slotIdx, v); $event.target.value = v ?? ''"
                                        placeholder="0"
                                        aria-label="Perkiraan jumlah pemain"
                                        class="w-11 h-10 rounded-lg border border-line bg-surface text-center text-sm font-bold text-ink tabular-nums focus:outline-none focus:border-accent"
                                    />
                                    <button
                                        type="button"
                                        @click="stepSlot({{ $cat->id }}, slotIdx, 1, getSlotMax({{ $cat->id }}))"
                                        :disabled="toInt(getSlotPlayers({{ $cat->id }}, slotIdx)) >= getSlotMax({{ $cat->id }})"
                                        aria-label="Tambah perkiraan pemain"
                                        class="pressable inline-flex h-10 w-10 items-center justify-center rounded-lg bg-surface-muted/60 border border-line text-ink font-bold text-base transition disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                                    >+</button>
                                </div>
                            </div>
                            <p
                                class="text-[11px] font-semibold text-amber-600 dark:text-amber-400"
                                x-show="getSlotMin({{ $cat->id }}) > 0 && toInt(getSlotPlayers({{ $cat->id }}, slotIdx)) > 0 && toInt(getSlotPlayers({{ $cat->id }}, slotIdx)) < getSlotMin({{ $cat->id }})"
                                x-cloak
                                x-text="'Di bawah minimum ' + getSlotMin({{ $cat->id }}) + ' pemain (perkiraan saja, belum memblokir pengiriman).'"
                            ></p>
                        </div>
                    </template>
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
                    <span class="text-xs font-semibold text-ink-muted" x-text="'Perkiraan Atlet · ' + modalCatName"></span>
                    <div class="inline-flex items-center rounded-2xl border border-line-strong bg-surface p-1.5 gap-2">
                        <button
                            type="button"
                            @click="stepSlot(modalCatId, modalSlotIdx, -1, modalMaxPlayers)"
                            :disabled="toInt(getSlotPlayers(modalCatId, modalSlotIdx)) <= 0"
                            aria-label="Kurangi perkiraan pemain"
                            class="pressable inline-flex h-12 w-12 items-center justify-center rounded-xl bg-surface-muted/70 border border-line text-ink font-bold text-xl transition disabled:opacity-40 disabled:cursor-not-allowed hover:bg-surface-muted"
                        >&minus;</button>
                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            :value="getSlotPlayers(modalCatId, modalSlotIdx) ?? ''"
                            @input="const v = clamp($event.target.value, 0, modalMaxPlayers); setSlotPlayers(modalCatId, modalSlotIdx, v); $event.target.value = v ?? ''"
                            placeholder="0"
                            aria-label="Input perkiraan jumlah pemain"
                            class="w-20 h-12 rounded-xl border border-line bg-surface text-center text-xl font-extrabold text-ink tabular-nums focus:outline-none focus:border-accent"
                        />
                        <button
                            type="button"
                            @click="stepSlot(modalCatId, modalSlotIdx, 1, modalMaxPlayers)"
                            :disabled="toInt(getSlotPlayers(modalCatId, modalSlotIdx)) >= modalMaxPlayers"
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
                                @click="setSlotPlayers(modalCatId, modalSlotIdx, preset)"
                                :class="toInt(getSlotPlayers(modalCatId, modalSlotIdx)) === preset ? 'border-accent bg-accent text-accent-fg' : 'border-line-strong bg-surface text-ink-muted hover:text-ink'"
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
