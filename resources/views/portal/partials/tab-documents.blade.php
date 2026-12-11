@php
    $catByType = collect($documentCategories)->keyBy(fn ($c) => $c['type']->value);
    $teamNameByPlayerId = [];
    foreach ($registration->teams as $regTeam) {
        foreach ($regTeam->players as $regPlayer) {
            $teamNameByPlayerId[$regPlayer->id] = $regTeam->display_name;
        }
    }
    $slotTypes = [
        App\Enums\DocumentType::BIRTH_CERT,
        App\Enums\DocumentType::REPORT_CARD,
        App\Enums\DocumentType::FAMILY_CARD,
        App\Enums\DocumentType::STUDENT_CARD,
    ];
    $statusMeta = [
        'empty' => ['label' => 'Belum diunggah', 'tone' => 'neutral'],
        'pending' => ['label' => 'Menunggu verifikasi', 'tone' => 'warning'],
        'approved' => ['label' => 'Disetujui', 'tone' => 'success'],
        'rejected' => ['label' => 'Ditolak — unggah ulang', 'tone' => 'danger'],
        'school' => ['label' => 'Berkas sekolah', 'tone' => 'success'],
    ];
    $toneFor = fn (string $status): string => $statusMeta[$status]['tone'] ?? 'neutral';
    $labelFor = fn (string $status): string => $statusMeta[$status]['label'] ?? $status;

    $zipReady = 0;
    $zipProblems = 0;
    foreach ($zipEntries as $zipIdx => $zipEntry) {
        $map = $zipMappings[$zipIdx] ?? null;
        if ($zipEntry['error'] !== null || $map === null || ($map['player_id'] ?? '') === '' || ($map['type'] ?? '') === '') {
            $zipProblems++;
        } else {
            $zipReady++;
        }
    }
@endphp

<div class="space-y-6">
    @if ($stepLocks['documents'] ?? false)
        <x-ui.empty-state
            title="Tahap 3 Terkunci"
            description="Lengkapi jumlah pemain minimal pada semua tim di Tahap 2 terlebih dahulu sebelum mengunggah berkas keabsahan."
        >
            <x-slot:icon>
                <svg class="h-5 w-5 text-ink-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
            </x-slot:icon>
            <button wire:click="setTab('roster')" type="button" class="btn-primary text-xs px-5">
                Kembali ke Tahap 2 (Roster)
            </button>
        </x-ui.empty-state>
    @else
    {{-- Ringkasan kelengkapan + pilihan cara pengisian --}}
    <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-ink">Berkas Keabsahan Pemain</h2>
                <p class="text-xs sm:text-sm text-ink-muted mt-1 max-w-2xl">
                    Berkas wajib: <strong>Akta Kelahiran</strong> dan <strong>Rapor / NISN</strong> untuk setiap pemain.
                    KK dan Kartu Pelajar bersifat melengkapi. Seluruh berkas tersimpan di storage privat dan dibersihkan setelah masa retensi turnamen.
                </p>
            </div>
            <x-ui.badge tone="success" :dot="true" class="shrink-0">Storage Privat</x-ui.badge>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs" aria-live="polite">
            <span class="rounded-full border border-line bg-surface-muted/60 px-3 py-1.5 font-semibold text-ink tabular-nums">
                Berkas wajib lengkap: {{ $documentProgress['required_complete'] }}/{{ $documentProgress['required_total'] }}
            </span>
            <span class="rounded-full border border-line bg-surface-muted/60 px-3 py-1.5 font-semibold text-ink-muted tabular-nums">
                Menunggu verifikasi: {{ $documentProgress['waiting'] }}
            </span>
            <span class="rounded-full border border-line bg-surface-muted/60 px-3 py-1.5 font-semibold text-emerald-700 dark:text-emerald-300 tabular-nums">
                Disetujui: {{ $documentProgress['approved'] }}
            </span>
            @if ($documentProgress['rejected'] > 0)
                <span class="rounded-full border border-rose-500/25 bg-rose-500/10 px-3 py-1.5 font-semibold text-rose-700 dark:text-rose-300 tabular-nums">
                    Ditolak (perlu unggah ulang): {{ $documentProgress['rejected'] }}
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 rounded-2xl bg-surface-muted p-1.5 border border-line" role="tablist" aria-label="Cara mengisi berkas">
            <button
                type="button"
                role="tab"
                aria-selected="{{ $docMode === 'bulk' ? 'true' : 'false' }}"
                wire:click="setDocMode('bulk')"
                class="pressable min-h-[48px] rounded-xl px-4 py-2 text-left transition {{ $docMode === 'bulk' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted hover:text-ink' }}"
            >
                <span class="block text-xs font-bold">Impor sekaligus (ZIP) — disarankan</span>
                <span class="block text-[11px] text-ink-muted mt-0.5">Semua pemain dalam satu file ZIP (PDF/JPG/PNG).</span>
            </button>
            <button
                type="button"
                role="tab"
                aria-selected="{{ $docMode === 'per_player' ? 'true' : 'false' }}"
                wire:click="setDocMode('per_player')"
                class="pressable min-h-[48px] rounded-xl px-4 py-2 text-left transition {{ $docMode === 'per_player' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted hover:text-ink' }}"
            >
                <span class="block text-xs font-bold">Isi satu per satu per pemain</span>
                <span class="block text-[11px] text-ink-muted mt-0.5">Untuk melengkapi berkas yang belum masuk dari impor ZIP. Boleh dicampur.</span>
            </button>
        </div>
        <p class="text-[11px] text-ink-subtle">
            Pilih salah satu cara — berkas yang sudah ada tidak akan terduplikasi. Impor ZIP melewati berkas yang sudah diunggah, mengganti yang ditolak panitia, dan tidak pernah mengubah berkas yang sudah disetujui.
        </p>
    </section>

    @if ($docMode === 'bulk')
    {{-- Impor massal ZIP --}}
    <section
        x-data="{ isUploading: false, progress: 0, dragging: false }"
        x-on:livewire-upload-start="isUploading = true"
        x-on:livewire-upload-finish="isUploading = false; progress = 0"
        x-on:livewire-upload-error="isUploading = false; progress = 0"
        x-on:livewire-upload-progress="progress = $event.detail.progress"
        class="surface-card rounded-[20px] p-5 sm:p-7 space-y-5"
    >
        <div class="border-b border-line pb-4">
            <h3 class="text-base font-bold text-ink">Impor Berkas Sekaligus (ZIP)</h3>
            <p class="text-xs sm:text-sm text-ink-muted mt-1 max-w-2xl">
                Unggah satu ZIP berisi berkas seluruh pemain. Beri nama file dengan NISN + jenis, misalnya
                <span class="font-mono">0123456789_akta.pdf</span> atau <span class="font-mono">0123456789_kk.jpg</span>,
                agar otomatis terpetakan ke pemain yang tepat. Berkas yang tidak cocok dapat dipilih manual pada pratinjau di bawah.
            </p>
            @if ($zipCategoryFocus)
                @php $focusType = App\Enums\DocumentType::tryFrom($zipCategoryFocus); @endphp
                <p class="text-xs font-semibold text-accent mt-2">
                    Fokus kategori: {{ $focusType?->shortLabel() }} — jenis berkas pada pratinjau otomatis diisi kategori ini.
                </p>
            @endif
        </div>

        <label
            for="zipFileInput"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="dragging = false; $refs.zipFile.files = $event.dataTransfer.files; $refs.zipFile.dispatchEvent(new Event('change', { bubbles: true }))"
            :class="dragging ? 'border-accent bg-accent-soft' : 'border-line-strong bg-surface-muted/40 hover:bg-surface-muted/80'"
            class="flex flex-col items-center justify-center rounded-2xl border border-dashed p-6 text-center cursor-pointer transition min-h-[120px]"
        >
            <input
                id="zipFileInput"
                x-ref="zipFile"
                type="file"
                wire:model="zipFile"
                accept=".zip"
                class="sr-only"
            />
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-surface border border-line text-ink-muted mb-2.5">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
            </span>
            @if ($zipFile)
                <p class="text-sm font-bold text-ink break-all">{{ $zipFile->getClientOriginalName() }}</p>
                <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-0.5 tabular-nums">
                    {{ round($zipFile->getSize() / 1024, 1) }} KB &mdash; klik untuk mengganti ZIP
                </p>
            @else
                <p class="text-sm font-semibold text-ink">Pilih atau seret file ZIP ke sini</p>
                <p class="text-xs text-ink-muted mt-0.5">Maksimal {{ $zipMaxMb }} MB &middot; Isi PDF/JPG/PNG, maks 5 MB per berkas &middot; Maksimal 100 berkas per ZIP</p>
            @endif
        </label>
        @error('zipFile') <span class="text-xs text-rose-600 dark:text-rose-400 block">{{ $message }}</span> @enderror

        <div x-show="isUploading" x-cloak class="space-y-1.5">
            <div class="flex justify-between text-xs text-ink-muted tabular-nums">
                <span>Mengunggah ZIP ke penyimpanan privat...</span>
                <span x-text="progress + '%'"></span>
            </div>
            <div class="h-1.5 w-full rounded-full bg-surface-muted overflow-hidden">
                <div class="h-full rounded-full bg-accent transition-[width] duration-150" :style="`width: ${progress}%`"></div>
            </div>
        </div>

        @if ($zipEntries !== [])
            <div class="space-y-3" wire:key="zip-preview-{{ count($zipEntries) }}">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-bold text-ink">{{ count($zipEntries) }} berkas di dalam ZIP</span>
                    <span class="text-emerald-700 dark:text-emerald-300 font-semibold tabular-nums">{{ $zipReady }} siap disimpan</span>
                    @if ($zipProblems > 0)
                        <span class="text-rose-600 dark:text-rose-400 font-semibold tabular-nums">{{ $zipProblems }} perlu diperiksa</span>
                    @endif
                </div>

                {{-- Desktop preview table --}}
                <div class="hidden md:block overflow-x-auto rounded-2xl border border-line">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-line text-ink-subtle uppercase tracking-wider text-[11px] font-semibold bg-surface-muted/40">
                                <th class="py-3 pl-4 pr-3">Nama Berkas</th>
                                <th class="py-3 px-3">Pemain / Target</th>
                                <th class="py-3 px-3">Jenis Berkas</th>
                                <th class="py-3 pl-3 pr-4">Status Ganti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($zipEntries as $entry)
                                @php
                                    $map = $zipMappings[$entry['index']] ?? ['player_id' => '', 'type' => '', 'replace' => false];
                                    $mapType = App\Enums\DocumentType::tryFrom((string) ($map['type'] ?? ''));
                                    $existingStatus = null;
                                    if ($mapType !== null && ($map['player_id'] ?? '') !== '') {
                                        if ($map['player_id'] === 'school') {
                                            $sd = $catByType[$mapType->value]['school_doc'] ?? null;
                                            $existingStatus = $sd?->status->value;
                                        } else {
                                            $existingStatus = $catByType[$mapType->value]['players'][(int) $map['player_id']]['status'] ?? null;
                                        }
                                    }
                                @endphp
                                <tr class="{{ $entry['error'] !== null ? 'bg-rose-500/5' : '' }}">
                                    <td class="py-3 pl-4 pr-3 max-w-[220px]">
                                        <span class="font-mono text-ink-muted break-all">{{ $entry['name'] }}</span>
                                        <span class="block text-[11px] text-ink-subtle tabular-nums">{{ round($entry['size'] / 1024, 1) }} KB</span>
                                        @if ($entry['error'])
                                            <span class="block text-[11px] font-semibold text-rose-600 dark:text-rose-400 mt-0.5">{{ $entry['error'] }}</span>
                                        @elseif ($existingStatus === 'approved')
                                            <span class="block text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 mt-0.5">Sudah disetujui — akan dilewati</span>
                                        @elseif ($existingStatus === 'pending')
                                            <span class="block text-[11px] font-semibold text-amber-600 dark:text-amber-400 mt-0.5">Sudah ada (menunggu) — dilewati kecuali dicentang ganti</span>
                                        @elseif ($existingStatus === 'rejected')
                                            <span class="block text-[11px] font-semibold text-rose-600 dark:text-rose-400 mt-0.5">Sebelumnya ditolak — akan diganti</span>
                                        @elseif ($existingStatus === 'school')
                                            <span class="block text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 mt-0.5">Sudah tercover berkas sekolah — akan dilewati</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        <select
                                            aria-label="Pemain untuk {{ $entry['name'] }}"
                                            wire:model.live="zipMappings.{{ $entry['index'] }}.player_id"
                                            class="input-field min-h-[36px] text-xs"
                                            @disabled($entry['error'] !== null)
                                        >
                                            <option value="">Pilih pemain...</option>
                                            <option value="school">Berkas sekolah (semua pemain)</option>
                                            @foreach ($documentPlayers as $opt)
                                                <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-3 px-3">
                                        <select
                                            aria-label="Jenis berkas untuk {{ $entry['name'] }}"
                                            wire:model.live="zipMappings.{{ $entry['index'] }}.type"
                                            class="input-field min-h-[36px] text-xs"
                                            @disabled($entry['error'] !== null)
                                        >
                                            <option value="">Pilih jenis...</option>
                                            @foreach (App\Enums\DocumentType::portalCases() as $ptype)
                                                <option value="{{ $ptype->value }}" @if($mapType !== null && !$ptype->allowsSchoolLevel() && ($map['player_id'] ?? '') === 'school') disabled @endif>
                                                    {{ $ptype->shortLabel() }}{{ $ptype->isPdfOnly() ? ' (PDF)' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-3 pl-3 pr-4">
                                        @if ($existingStatus === 'pending')
                                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink cursor-pointer">
                                                <input type="checkbox" wire:model.live="zipMappings.{{ $entry['index'] }}.replace" class="h-4 w-4 rounded accent-accent" />
                                                Ganti berkas lama
                                            </label>
                                        @else
                                            <span class="text-ink-subtle">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile preview cards --}}
                <div class="md:hidden space-y-3">
                    @foreach ($zipEntries as $entry)
                        @php
                            $map = $zipMappings[$entry['index']] ?? ['player_id' => '', 'type' => '', 'replace' => false];
                            $mapType = App\Enums\DocumentType::tryFrom((string) ($map['type'] ?? ''));
                            $existingStatus = null;
                            if ($mapType !== null && ($map['player_id'] ?? '') !== '') {
                                if ($map['player_id'] === 'school') {
                                    $sd = $catByType[$mapType->value]['school_doc'] ?? null;
                                    $existingStatus = $sd?->status->value;
                                } else {
                                    $existingStatus = $catByType[$mapType->value]['players'][(int) $map['player_id']]['status'] ?? null;
                                }
                            }
                        @endphp
                        <div class="rounded-2xl border {{ $entry['error'] !== null ? 'border-rose-500/30 bg-rose-500/5' : 'border-line' }} p-4 space-y-3">
                            <div>
                                <p class="text-xs font-mono text-ink break-all">{{ $entry['name'] }}</p>
                                <p class="text-[11px] text-ink-subtle tabular-nums">{{ round($entry['size'] / 1024, 1) }} KB</p>
                                @if ($entry['error'])
                                    <p class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 mt-0.5">{{ $entry['error'] }}</p>
                                @elseif ($existingStatus === 'approved')
                                    <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 mt-0.5">Sudah disetujui — akan dilewati</p>
                                @elseif ($existingStatus === 'pending')
                                    <p class="text-[11px] font-semibold text-amber-600 dark:text-amber-400 mt-0.5">Sudah ada (menunggu) — dilewati kecuali dicentang ganti</p>
                                @elseif ($existingStatus === 'rejected')
                                    <p class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 mt-0.5">Sebelumnya ditolak — akan diganti</p>
                                @endif
                            </div>
                            <div>
                                <label for="zip-player-{{ $entry['index'] }}" class="block text-[11px] font-semibold text-ink mb-1">Pemain / Target</label>
                                <select id="zip-player-{{ $entry['index'] }}" wire:model.live="zipMappings.{{ $entry['index'] }}.player_id" class="input-field min-h-[44px] text-xs" @disabled($entry['error'] !== null)>
                                    <option value="">Pilih pemain...</option>
                                    <option value="school">Berkas sekolah (semua pemain)</option>
                                    @foreach ($documentPlayers as $opt)
                                        <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="zip-type-{{ $entry['index'] }}" class="block text-[11px] font-semibold text-ink mb-1">Jenis Berkas</label>
                                <select id="zip-type-{{ $entry['index'] }}" wire:model.live="zipMappings.{{ $entry['index'] }}.type" class="input-field min-h-[44px] text-xs" @disabled($entry['error'] !== null)>
                                    <option value="">Pilih jenis...</option>
                                    @foreach (App\Enums\DocumentType::portalCases() as $ptype)
                                        <option value="{{ $ptype->value }}">{{ $ptype->shortLabel() }}{{ $ptype->isPdfOnly() ? ' (PDF)' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if ($existingStatus === 'pending')
                                <label class="flex items-center gap-2 text-xs font-semibold text-ink cursor-pointer min-h-[44px]">
                                    <input type="checkbox" wire:model.live="zipMappings.{{ $entry['index'] }}.replace" class="h-4 w-4 rounded" />
                                    Ganti berkas lama yang menunggu verifikasi
                                </label>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-col sm:flex-row gap-2 sm:justify-end pt-1">
                    <button type="button" wire:click="cancelZipImport" class="btn-secondary text-xs px-5 min-h-[44px] w-full sm:w-auto">
                        Batalkan impor
                    </button>
                    <button
                        type="button"
                        wire:click="confirmZipImport"
                        wire:loading.attr="disabled"
                        wire:target="confirmZipImport"
                        @disabled($zipProblems > 0)
                        class="btn-primary text-xs px-5 min-h-[44px] w-full sm:w-auto disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="confirmZipImport">Simpan {{ $zipReady }} berkas</span>
                        <span wire:loading wire:target="confirmZipImport">Menyimpan...</span>
                    </button>
                </div>
            </div>
        @endif
    </section>
    @endif

    {{-- Card per kategori berkas --}}
    <section class="space-y-3">
        <h3 class="text-base font-bold text-ink px-1">Status per Kategori Berkas</h3>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach ($documentCategories as $cat)
                @php
                    $ctype = $cat['type'];
                    $schoolDoc = $cat['school_doc'];
                @endphp
                <article class="surface-card rounded-[20px] p-5 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-sm font-bold text-ink">{{ $ctype->shortLabel() }}</h4>
                            <p class="text-[11px] text-ink-subtle mt-0.5">
                                {{ $ctype->isPdfOnly() ? 'Format PDF saja' : 'PDF / JPG / PNG' }} &middot; maks {{ $slotMaxMb }} MB
                            </p>
                        </div>
                        <div class="flex flex-wrap justify-end gap-1.5 shrink-0">
                            @if ($ctype->allowsSchoolLevel())
                                <x-ui.badge tone="accent">Bisa level sekolah</x-ui.badge>
                            @endif
                            @if ($cat['required'])
                                <x-ui.badge tone="danger">Wajib</x-ui.badge>
                            @else
                                <x-ui.badge tone="neutral">Melengkapi</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    <div class="h-1.5 w-full rounded-full bg-surface-muted overflow-hidden" role="progressbar" aria-valuenow="{{ $cat['total'] > 0 ? (int) round($cat['complete'] / $cat['total'] * 100) : 0 }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kelengkapan {{ $ctype->shortLabel() }}">
                        <div class="h-full rounded-full {{ $cat['complete'] === $cat['total'] && $cat['total'] > 0 ? 'bg-emerald-500' : 'bg-accent' }}" style="width: {{ $cat['total'] > 0 ? (int) round($cat['complete'] / $cat['total'] * 100) : 0 }}%"></div>
                    </div>
                    <p class="text-xs text-ink-muted tabular-nums">
                        <strong class="text-ink">{{ $cat['complete'] }}/{{ $cat['total'] }}</strong> pemain tercover
                        @if ($schoolDoc)
                            &middot; Berkas sekolah: <strong class="{{ $schoolDoc->status === App\Enums\VerificationStatus::REJECTED ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-300' }}">{{ $labelFor($schoolDoc->status->value) }}</strong>
                        @endif
                    </p>

                    @if ($ctype->allowsSchoolLevel())
                        <div class="rounded-2xl border border-line bg-surface-muted/40 p-3 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-bold text-ink">Berkas sekolah (satu untuk semua pemain)</p>
                                @if ($schoolDoc)
                                    <x-ui.badge :tone="$toneFor($schoolDoc->status->value)">{{ $labelFor($schoolDoc->status->value) }}</x-ui.badge>
                                @else
                                    <x-ui.badge tone="neutral">Belum diunggah</x-ui.badge>
                                @endif
                            </div>
                            @if ($schoolDoc)
                                <p class="text-[11px] font-mono text-ink-subtle truncate">{{ $schoolDoc->original_name }} ({{ round($schoolDoc->size / 1024, 1) }} KB)</p>
                                @if ($schoolDoc->review_note)
                                    <p class="text-[11px] text-rose-600 dark:text-rose-400">Catatan panitia: {{ $schoolDoc->review_note }}</p>
                                @endif
                                <div class="flex gap-2">
                                    <a href="{{ route('documents.download', $schoolDoc) }}" class="btn-secondary min-h-[36px] px-3 text-xs">Unduh</a>
                                    @if ($schoolDoc->status !== App\Enums\VerificationStatus::APPROVED)
                                        <label for="slot-school-{{ $ctype->value }}" class="btn-secondary min-h-[36px] px-3 text-xs cursor-pointer inline-flex items-center">Ganti berkas</label>
                                        <input id="slot-school-{{ $ctype->value }}" type="file" wire:model="slotFiles.school.{{ $ctype->value }}" accept="{{ $ctype->isPdfOnly() ? '.pdf' : '.pdf,.jpg,.jpeg,.png' }}" class="sr-only" />
                                    @endif
                                </div>
                            @else
                                <label for="slot-school-{{ $ctype->value }}" class="btn-secondary min-h-[44px] px-4 text-xs cursor-pointer inline-flex items-center w-full sm:w-auto justify-center">Unggah berkas sekolah</label>
                                <input id="slot-school-{{ $ctype->value }}" type="file" wire:model="slotFiles.school.{{ $ctype->value }}" accept="{{ $ctype->isPdfOnly() ? '.pdf' : '.pdf,.jpg,.jpeg,.png' }}" class="sr-only" />
                            @endif
                        </div>
                    @endif

                    <div class="flex flex-col sm:flex-row gap-2">
                        <button type="button" wire:click="focusCategoryImport('{{ $ctype->value }}')" class="btn-primary text-xs px-4 min-h-[44px] flex-1">
                            Impor ZIP kategori ini
                        </button>
                        @if ($ctype !== App\Enums\DocumentType::LOI_SIGNED)
                            <button type="button" wire:click="setDocMode('per_player')" class="btn-secondary text-xs px-4 min-h-[44px] flex-1">
                                Isi per pemain
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @if ($docMode === 'per_player')
    {{-- Pengisian satu per satu per pemain --}}
    <section class="space-y-3">
        <div>
            <h3 class="text-base font-bold text-ink px-1">Isi Berkas Per Pemain</h3>
            <p class="text-[11px] text-ink-subtle px-1 mt-0.5">Ketuk slot untuk memilih foto/PDF langsung dari HP. Berkas yang sudah disetujui panitia tidak dapat diganti.</p>
        </div>
        @error('slotFiles') <p class="text-xs text-rose-600 dark:text-rose-400 px-1">{{ $message }}</p> @enderror

        @forelse ($registration->teams as $team)
            <div class="space-y-3">
                <h4 class="text-sm font-bold text-ink px-1 pt-1">{{ $team->display_name }}</h4>
                @foreach ($team->players as $player)
                    <article class="surface-card rounded-[20px] p-4 sm:p-5 space-y-3">
                        @php $photoDoc = $player->documents->firstWhere('type', \App\Enums\DocumentType::PHOTO); @endphp
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($photoDoc)
                                <img src="{{ route('documents.preview', $photoDoc) }}" alt="Foto {{ $player->full_name }}" class="h-10 w-10 rounded-full object-cover border border-line shrink-0" loading="lazy" />
                            @else
                                <span class="inline-flex h-10 w-10 rounded-full bg-surface-muted border border-line items-center justify-center text-xs font-bold text-ink-muted shrink-0">#{{ $player->jersey_number }}</span>
                            @endif
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ink truncate">#{{ $player->jersey_number }} &mdash; {{ $player->full_name }}</p>
                                <p class="text-[11px] text-ink-muted tabular-nums">NISN {{ $player->nisn }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            @foreach ($slotTypes as $stype)
                                @php
                                    $slot = $catByType[$stype->value]['players'][$player->id] ?? ['document' => null, 'status' => 'empty'];
                                    $sdoc = $slot['document'];
                                    $sstatus = $slot['status'];
                                    $slotId = 'slot-' . $player->id . '-' . $stype->value;
                                @endphp
                                <div class="rounded-2xl border {{ $sstatus === 'rejected' ? 'border-rose-500/30 bg-rose-500/5' : 'border-line bg-surface-muted/30' }} p-3 space-y-1.5">
                                    <div class="flex items-start justify-between gap-1.5">
                                        <p class="text-[11px] font-bold text-ink leading-tight">{{ $stype->shortLabel() }}</p>
                                        <x-ui.badge :tone="$toneFor($sstatus)">{{ $labelFor($sstatus) }}</x-ui.badge>
                                    </div>
                                    @if ($sdoc)
                                        <p class="text-[11px] font-mono text-ink-subtle truncate" title="{{ $sdoc->original_name }}">{{ $sdoc->original_name }}</p>
                                        @if ($sdoc->review_note)
                                            <p class="text-[11px] text-rose-600 dark:text-rose-400">Catatan: {{ $sdoc->review_note }}</p>
                                        @endif
                                        <div class="flex flex-wrap gap-1.5 pt-0.5">
                                            <a href="{{ route('documents.download', $sdoc) }}" class="text-[11px] font-semibold text-accent hover:underline inline-flex min-h-[32px] items-center">Unduh</a>
                                            @if ($sdoc->status !== App\Enums\VerificationStatus::APPROVED)
                                                <button
                                                    type="button"
                                                    @click="window.dispatchEvent(new CustomEvent('open-confirm', {
                                                        detail: {
                                                            title: 'Hapus Berkas?',
                                                            message: 'Berkas {{ addslashes($sdoc->original_name) }} akan dihapus permanen.',
                                                            confirmLabel: 'Hapus',
                                                            tone: 'danger',
                                                            onConfirm: () => $wire.deleteDocumentAction({{ $sdoc->id }})
                                                        }
                                                    }))"
                                                    class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 hover:underline min-h-[32px]"
                                                >
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    @elseif ($sstatus === 'school')
                                        <p class="text-[11px] text-ink-subtle">Tercover berkas sekolah untuk kategori ini.</p>
                                    @endif
                                    @if ($sstatus !== 'approved')
                                        <label for="{{ $slotId }}" class="pressable inline-flex items-center justify-center w-full min-h-[36px] rounded-xl border border-dashed border-line-strong bg-surface px-2 text-[11px] font-bold text-ink cursor-pointer hover:border-accent">
                                            {{ $sdoc ? 'Ganti berkas' : '+ Unggah' }}
                                        </label>
                                        <input id="{{ $slotId }}" type="file" wire:model="slotFiles.{{ $player->id }}.{{ $stype->value }}" accept="{{ $stype->isPdfOnly() ? '.pdf' : '.pdf,.jpg,.jpeg,.png' }}" class="sr-only" />
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        @empty
            <div class="p-6">
                <x-ui.empty-state title="Belum Ada Pemain" description="Tambahkan pemain di Tahap 2 (Roster) terlebih dahulu." />
            </div>
        @endforelse
    </section>
    @endif

    {{-- Daftar Berkas Terunggah --}}
    <section class="surface-card rounded-[20px] overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 sm:px-6 border-b border-line">
            <div>
                <h3 class="text-base font-bold text-ink">Daftar Berkas Terunggah</h3>
                <p class="text-xs text-ink-muted tabular-nums">Total {{ $allDocs->count() }} dokumen tersimpan</p>
            </div>

            <div class="snap-strip gap-1 rounded-xl bg-surface-muted p-1 border border-line">
                @foreach ([
                    'all' => 'Semua',
                    'pending' => 'Menunggu',
                    'approved' => 'Disetujui',
                    'rejected' => 'Ditolak',
                ] as $fKey => $fLabel)
                    <button
                        type="button"
                        wire:click="setDocFilter('{{ $fKey }}')"
                        class="pressable min-h-[34px] px-3 rounded-lg text-xs font-semibold transition {{ $docFilter === $fKey ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted hover:text-ink' }}"
                    >
                        {{ $fLabel }}
                    </button>
                @endforeach
            </div>
        </div>

        @if ($filteredDocs->isEmpty())
            <div class="p-6">
                <x-ui.empty-state
                    title="Belum Ada Berkas"
                    description="{{ $docFilter === 'all' ? 'Unggah dokumen persyaratan pemain, tim, atau surat LOI melalui formulir di atas.' : 'Tidak ada dokumen dengan status tersebut.' }}"
                />
            </div>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-line text-ink-subtle uppercase tracking-wider text-[11px] font-semibold bg-surface-muted/40">
                            <th class="py-3 pl-6 pr-3">Tipe Dokumen</th>
                            <th class="py-3 px-3">Pemilik / Target</th>
                            <th class="py-3 px-3">Nama Berkas</th>
                            <th class="py-3 px-3">Ukuran</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3">Catatan Panitia</th>
                            <th class="py-3 pl-3 pr-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($filteredDocs as $doc)
                            @php
                                $docTone = match ($doc->status->color()) {
                                    'success' => 'success',
                                    'danger' => 'danger',
                                    default => 'warning',
                                };
                            @endphp
                            <tr class="hover:bg-surface-muted/40 transition">
                                <td class="py-3.5 pl-6 pr-3 font-bold text-ink">{{ $doc->type->label() }}</td>
                                <td class="py-3.5 px-3 text-ink-muted">
                                    @if ($doc->documentable instanceof \App\Models\Player)
                                        {{ $doc->documentable->full_name }} ({{ $teamNameByPlayerId[$doc->documentable->id] ?? '' }})
                                    @elseif ($doc->documentable instanceof \App\Models\Team)
                                        Tim {{ $doc->documentable->display_name }}
                                    @else
                                        Surat LOI Sekolah
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 font-mono text-ink-muted truncate max-w-[200px]">{{ $doc->original_name }}</td>
                                <td class="py-3.5 px-3 text-ink-muted tabular-nums">{{ round($doc->size / 1024, 1) }} KB</td>
                                <td class="py-3.5 px-3">
                                    <x-ui.badge :tone="$docTone">{{ $doc->status->label() }}</x-ui.badge>
                                </td>
                                <td class="py-3.5 px-3 {{ $doc->status === \App\Enums\VerificationStatus::REJECTED ? 'text-rose-600 dark:text-rose-400 font-medium' : 'text-ink-muted' }}">
                                    {{ $doc->review_note ?? '—' }}
                                </td>
                                <td class="py-3.5 pl-3 pr-6 text-right space-x-3">
                                    <a href="{{ route('documents.download', $doc) }}" class="font-semibold text-accent hover:underline">Unduh</a>
                                    @if ($doc->status !== App\Enums\VerificationStatus::APPROVED)
                                        <button
                                            type="button"
                                            @click="window.dispatchEvent(new CustomEvent('open-confirm', {
                                                detail: {
                                                    title: 'Hapus Berkas?',
                                                    message: 'Berkas {{ addslashes($doc->original_name) }} akan dihapus permanen dari penyimpanan.',
                                                    confirmLabel: 'Hapus Berkas',
                                                    tone: 'danger',
                                                    onConfirm: () => $wire.deleteDocumentAction({{ $doc->id }})
                                                }
                                            }))"
                                            class="font-semibold text-rose-600 dark:text-rose-400 hover:underline"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-line">
                @foreach ($filteredDocs as $doc)
                    @php
                        $docTone = match ($doc->status->color()) {
                            'success' => 'success',
                            'danger' => 'danger',
                            default => 'warning',
                        };
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ink">{{ $doc->type->label() }}</p>
                                <p class="text-xs text-ink-muted truncate">
                                    @if ($doc->documentable instanceof \App\Models\Player)
                                        {{ $doc->documentable->full_name }} ({{ $teamNameByPlayerId[$doc->documentable->id] ?? '' }})
                                    @elseif ($doc->documentable instanceof \App\Models\Team)
                                        Tim {{ $doc->documentable->display_name }}
                                    @else
                                        Surat LOI Sekolah
                                    @endif
                                </p>
                            </div>
                            <x-ui.badge :tone="$docTone">{{ $doc->status->label() }}</x-ui.badge>
                        </div>
                        <p class="text-xs font-mono text-ink-subtle truncate">{{ $doc->original_name }} ({{ round($doc->size / 1024, 1) }} KB)</p>
                        @if ($doc->review_note)
                            <div class="rounded-xl p-2.5 text-xs {{ $doc->status === \App\Enums\VerificationStatus::REJECTED ? 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border border-rose-500/20' : 'bg-surface-muted text-ink-muted' }}">
                                Catatan: {{ $doc->review_note }}
                            </div>
                        @endif
                        <div class="flex items-center justify-end gap-2 pt-1">
                            <a href="{{ route('documents.download', $doc) }}" class="btn-secondary min-h-[36px] px-3 text-xs">Unduh</a>
                            @if ($doc->status !== App\Enums\VerificationStatus::APPROVED)
                                <button
                                    type="button"
                                    @click="window.dispatchEvent(new CustomEvent('open-confirm', {
                                        detail: {
                                            title: 'Hapus Berkas?',
                                            message: 'Berkas {{ addslashes($doc->original_name) }} akan dihapus permanen.',
                                            confirmLabel: 'Hapus',
                                            tone: 'danger',
                                            onConfirm: () => $wire.deleteDocumentAction({{ $doc->id }})
                                        }
                                    }))"
                                    class="pressable min-h-[36px] px-3 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-500/10"
                                >
                                    Hapus
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Submit & Lock Roster + Documents per Team --}}
    <section class="surface-card rounded-[20px] p-5 sm:p-6 space-y-4">
        <div class="border-b border-line pb-3">
            <h3 class="text-base font-bold text-ink">Penyerahan Roster &amp; Berkas ke Panitia</h3>
            <p class="text-xs text-ink-muted mt-1">
                Pastikan seluruh pemain di setiap tim sudah mengunggah <strong>Akta Kelahiran</strong> dan <strong>Rapor / Kartu NISN</strong> sebelum mengunci dan menyerahkan ke panitia.
            </p>
        </div>

        @if ($errors->has('documents') || $errors->has('players') || $errors->has('officials') || $errors->has('jersey_number') || $errors->has('nisn') || $errors->has('eligibility') || $errors->has('deadline'))
            <div class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-4 text-xs text-rose-700 dark:text-rose-300 space-y-1" role="alert">
                @error('documents') <div>&bull; {{ $message }}</div> @enderror
                @error('players') <div>&bull; {{ $message }}</div> @enderror
                @error('officials') <div>&bull; {{ $message }}</div> @enderror
                @error('jersey_number') <div>&bull; {{ $message }}</div> @enderror
                @error('nisn') <div>&bull; {{ $message }}</div> @enderror
                @error('eligibility') <div>&bull; {{ $message }}</div> @enderror
                @error('deadline') <div>&bull; {{ $message }}</div> @enderror
            </div>
        @endif

        <div class="divide-y divide-line">
            @foreach ($registration->teams as $t)
                @php
                    $totalPlayers = $t->players->count();
                    $requiredTypes = App\Services\DocumentRequirements::requiredPlayerTypes();
                    $completePlayers = $t->players->filter(function ($p) use ($requiredTypes, $registration): bool {
                        foreach ($requiredTypes as $reqType) {
                            $doc = App\Services\DocumentRequirements::latestOfType($p->documents, $reqType);
                            if (App\Services\DocumentRequirements::isSatisfied($doc)) {
                                continue;
                            }
                            if ($reqType->schoolLevelCoversPlayers()) {
                                $schoolDoc = App\Services\DocumentRequirements::latestOfType($registration->documents, $reqType);
                                if (App\Services\DocumentRequirements::isSatisfied($schoolDoc)) {
                                    continue;
                                }
                            }
                            return false;
                        }
                        return true;
                    })->count();
                    $allReady = $totalPlayers > 0 && $completePlayers === $totalPlayers;
                @endphp
                <div class="py-3.5 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm text-ink">{{ $t->display_name }}</span>
                            <x-ui.badge :tone="match ($t->status->color()) { 'success' => 'success', 'danger' => 'danger', 'gray' => 'neutral', 'info' => 'accent', default => 'warning' }" :dot="true">
                                {{ $t->status->label() }}
                            </x-ui.badge>
                        </div>
                        <p class="text-xs text-ink-muted mt-1 tabular-nums">
                            Kelengkapan berkas wajib pemain: <strong class="{{ $allReady ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $completePlayers }} / {{ $totalPlayers }} pemain</strong>
                        </p>
                        @if ($t->review_reason && in_array($t->status, [App\Enums\TeamStatus::REJECTED, App\Enums\TeamStatus::DRAFT], true))
                            <p class="text-xs {{ $t->status === App\Enums\TeamStatus::REJECTED ? 'text-rose-600 dark:text-rose-400 font-medium' : 'text-amber-700 dark:text-amber-300' }} mt-1">
                                Catatan panitia: {{ $t->review_reason }}
                            </p>
                        @endif
                    </div>

                    @if ($t->status === App\Enums\TeamStatus::DRAFT)
                        <button
                            type="button"
                            @click="window.dispatchEvent(new CustomEvent('open-confirm', {
                                detail: {
                                    title: 'Kunci & Serahkan Roster + Berkas?',
                                    message: 'Setelah diserahkan, susunan pemain dan berkas {{ $t->display_name }} akan dikunci untuk proses verifikasi panitia.',
                                    confirmLabel: 'Ya, Kunci & Serahkan',
                                    tone: 'accent',
                                    onConfirm: () => $wire.submitRosterAction({{ $t->id }})
                                }
                            }))"
                            class="btn-primary text-xs px-5 shrink-0 min-h-[44px]"
                        >
                            Kunci &amp; Serahkan ke Panitia
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
    @endif
</div>
