<form wire:submit="submitLoiAction" class="space-y-6">
    {{-- Section 1: Category Selection --}}
    <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-5">
        <div class="border-b border-line pb-4">
            <h2 class="text-base sm:text-lg font-bold text-ink">1. Pemilihan Kategori Tim</h2>
            <p class="text-xs sm:text-sm text-ink-muted mt-1">
                Pilih satu atau lebih kategori yang akan diikuti oleh {{ $school->name }}. Biaya dan estimasi diskon terhitung otomatis di bawah.
            </p>
            @error('selectedCategories')
                <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-2">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @foreach ($categories as $cat)
                @php
                    $isSelected = in_array($cat->id, $selectedCategories);
                @endphp
                <label class="pressable relative flex flex-col justify-between p-5 rounded-2xl border cursor-pointer select-none transition {{ $isSelected ? 'border-accent bg-accent-soft ring-1 ring-accent' : 'border-line bg-surface hover:border-line-strong' }}">
                    <input
                        type="checkbox"
                        wire:model.live="selectedCategories"
                        value="{{ $cat->id }}"
                        class="sr-only"
                    />

                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <x-ui.badge :tone="$cat->gender->value === 'male' ? 'info' : 'accent'">
                                {{ $cat->level->label() }} {{ $cat->gender->label() }}
                            </x-ui.badge>

                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border transition {{ $isSelected ? 'bg-accent border-accent text-accent-fg' : 'border-line-strong bg-surface-muted text-transparent' }}" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                        </div>

                        <h3 class="text-base font-extrabold text-ink mt-3">{{ $cat->display_name }}</h3>
                    </div>

                    <div class="mt-4 pt-3.5 border-t border-line space-y-1.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-ink-muted">Biaya pendaftaran</span>
                            <span class="font-extrabold text-ink tabular-nums">Rp {{ number_format($cat->fee, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-ink-muted">
                            <span>Kuota &amp; pemain</span>
                            <span class="tabular-nums">{{ $cat->quota }} tim &middot; {{ $cat->min_players }}–{{ $cat->max_players }} org</span>
                        </div>
                    </div>
                </label>
            @endforeach
        </div>
    </section>

    {{-- Section 2: Manager Contact --}}
    <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-5">
        <div class="border-b border-line pb-4">
            <h2 class="text-base sm:text-lg font-bold text-ink">2. Data Penanggung Jawab Kontingen</h2>
            <p class="text-xs sm:text-sm text-ink-muted mt-1">
                Kontak resmi yang akan dihubungi terkait jadwal, verifikasi keabsahan, dan technical meeting.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="loi_manager_name" class="block text-xs font-semibold text-ink mb-1.5">Nama Manajer / Pelatih</label>
                <input id="loi_manager_name" type="text" wire:model="manager_name" class="input-field" placeholder="Nama lengkap">
                @error('manager_name') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="loi_manager_phone" class="block text-xs font-semibold text-ink mb-1.5">Nomor HP / WhatsApp</label>
                <input id="loi_manager_phone" type="tel" inputmode="tel" wire:model="manager_phone" class="input-field" placeholder="08xxxxxxxxxx">
                @error('manager_phone') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="loi_manager_email" class="block text-xs font-semibold text-ink mb-1.5">Alamat Email Resmi</label>
                <input id="loi_manager_email" type="email" wire:model="manager_email" class="input-field" placeholder="email@sekolah.sch.id">
                @error('manager_email') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
            </div>
        </div>

        <div>
            <label for="loi_notes" class="block text-xs font-semibold text-ink mb-1.5">Catatan Tambahan (Opsional)</label>
            <textarea id="loi_notes" wire:model="notes" rows="2" class="input-field" placeholder="Kebutuhan khusus atau keterangan kontingen"></textarea>
            @error('notes') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
        </div>
    </section>

    {{-- Section 3: Service Packages with Touch-Friendly Stepper --}}
    @if ($servicePackages->isNotEmpty())
        <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-5">
            <div class="border-b border-line pb-4">
                <h2 class="text-base sm:text-lg font-bold text-ink">3. Paket Layanan Kontingen (Opsional)</h2>
                <p class="text-xs sm:text-sm text-ink-muted mt-1">
                    Opsi penginapan hotel rekanan, shuttle transportasi lokal, dan konsumsi harian kontingen.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($servicePackages as $package)
                    @php
                        $qty = (int) ($selectedServices[$package->id] ?? 0);
                    @endphp
                    <div class="rounded-2xl border {{ $qty > 0 ? 'border-accent bg-accent-soft/50' : 'border-line bg-surface-muted/40' }} p-5 flex flex-col justify-between gap-4 transition">
                        <div>
                            <x-ui.badge tone="neutral">{{ $package->type->label() }}</x-ui.badge>
                            <h3 class="text-sm font-bold text-ink mt-2.5">{{ $package->name }}</h3>
                            <p class="text-xs text-ink-muted mt-1 leading-relaxed">{{ $package->description }}</p>
                            <p class="mt-3 text-sm font-extrabold text-ink tabular-nums">
                                Rp {{ number_format($package->unit_price, 0, ',', '.') }}
                                <span class="text-xs font-medium text-ink-muted">/ {{ $package->unit }}</span>
                            </p>
                        </div>

                        <div class="pt-3 border-t border-line flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-ink-muted">Jumlah</span>
                            <div class="inline-flex items-center gap-1.5">
                                <button
                                    type="button"
                                    wire:click="decrementService({{ $package->id }})"
                                    aria-label="Kurangi jumlah {{ $package->name }}"
                                    class="pressable inline-flex h-10 w-10 items-center justify-center rounded-xl border border-line-strong bg-surface text-ink font-bold text-base"
                                >
                                    &minus;
                                </button>
                                <input
                                    type="number"
                                    min="0"
                                    max="99"
                                    inputmode="numeric"
                                    wire:model.live="selectedServices.{{ $package->id }}"
                                    aria-label="Jumlah {{ $package->name }}"
                                    class="w-14 h-10 rounded-xl border border-line bg-surface text-center text-sm font-bold text-ink tabular-nums focus:outline-none focus:border-accent"
                                />
                                <button
                                    type="button"
                                    wire:click="incrementService({{ $package->id }})"
                                    aria-label="Tambah jumlah {{ $package->name }}"
                                    class="pressable inline-flex h-10 w-10 items-center justify-center rounded-xl border border-line-strong bg-surface text-ink font-bold text-base"
                                >
                                    +
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Live Fee Estimator & Submit Bar --}}
    <section class="surface-card rounded-[20px] p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-accent-border">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                <span class="font-semibold text-ink tabular-nums">{{ $livePricing['total_teams'] }} tim dipilih</span>
                @if ($livePricing['discount_total'] > 0)
                    <x-ui.badge tone="success">Hemat Rp {{ number_format($livePricing['discount_total'], 0, ',', '.') }}</x-ui.badge>
                @endif
                @if ($servicesTotal > 0)
                    <span class="tabular-nums">+ Layanan Rp {{ number_format($servicesTotal, 0, ',', '.') }}</span>
                @endif
            </div>
            <p class="text-xl sm:text-2xl font-extrabold text-ink tabular-nums">
                Estimasi Total: <span class="text-accent">Rp {{ number_format($livePricing['final_total'] + $servicesTotal, 0, ',', '.') }}</span>
            </p>
        </div>

        <button type="submit" class="btn-primary px-6 py-3 text-sm shrink-0">
            Simpan &amp; Lanjut ke Roster &rarr;
        </button>
    </section>
</form>
