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
    {{-- Upload Private Document Box --}}
    <section
        x-data="{ isUploading: false, progress: 0, dragging: false }"
        x-on:livewire-upload-start="isUploading = true"
        x-on:livewire-upload-finish="isUploading = false; progress = 0"
        x-on:livewire-upload-error="isUploading = false; progress = 0"
        x-on:livewire-upload-progress="progress = $event.detail.progress"
        class="surface-card rounded-[20px] p-5 sm:p-7 space-y-5"
    >
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 border-b border-line pb-4">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-ink">Unggah Berkas Keabsahan Privat</h2>
                <p class="text-xs sm:text-sm text-ink-muted mt-1 max-w-2xl">
                    Sesuai UU PDP, seluruh dokumen identitas disimpan pada storage privat terenkripsi dan otomatis dibersihkan setelah masa retensi turnamen.
                </p>
            </div>
            <x-ui.badge tone="success" :dot="true" class="shrink-0">Storage Privat</x-ui.badge>
        </div>

        <form wire:submit="uploadDocumentAction" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="uploadTargetType" class="block text-xs font-semibold text-ink mb-1.5">Target Berkas</label>
                    <select id="uploadTargetType" wire:model.live="uploadTargetType" class="input-field">
                        <option value="player">Pemain</option>
                        <option value="team">Tim</option>
                        <option value="registration">Pendaftaran Sekolah (LOI)</option>
                    </select>
                </div>

                @if ($uploadTargetType === 'player')
                    <div>
                        <label for="uploadTargetId" class="block text-xs font-semibold text-ink mb-1.5">Pilih Pemain</label>
                        <select id="uploadTargetId" wire:model="uploadTargetId" class="input-field">
                            <option value="">Pilih pemain...</option>
                            @foreach ($registration->teams as $t)
                                <optgroup label="{{ $t->display_name }}">
                                    @foreach ($t->players as $pl)
                                        <option value="{{ $pl->id }}">#{{ $pl->jersey_number }} &mdash; {{ $pl->full_name }} ({{ $pl->nisn }})</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('uploadTargetId') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                @elseif ($uploadTargetType === 'team')
                    <div>
                        <label for="uploadTargetId" class="block text-xs font-semibold text-ink mb-1.5">Pilih Tim</label>
                        <select id="uploadTargetId" wire:model="uploadTargetId" class="input-field">
                            <option value="">Pilih tim...</option>
                            @foreach ($registration->teams as $t)
                                <option value="{{ $t->id }}">{{ $t->display_name }}</option>
                            @endforeach
                        </select>
                        @error('uploadTargetId') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                @else
                    <input type="hidden" wire:model="uploadTargetId" value="{{ $registration->id }}">
                @endif

                <div>
                    <label for="uploadDocType" class="block text-xs font-semibold text-ink mb-1.5">Jenis Dokumen</label>
                    <select id="uploadDocType" wire:model="uploadDocType" class="input-field">
                        @foreach (App\Enums\DocumentType::uploadableCases() as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Interactive Drag & Drop Zone --}}
            <label
                for="uploadFileInput"
                @dragover.prevent="dragging = true"
                @dragleave.prevent="dragging = false"
                @drop.prevent="dragging = false; $refs.docFile.files = $event.dataTransfer.files; $refs.docFile.dispatchEvent(new Event('change', { bubbles: true }))"
                :class="dragging ? 'border-accent bg-accent-soft' : 'border-line-strong bg-surface-muted/40 hover:bg-surface-muted/80'"
                class="flex flex-col items-center justify-center rounded-2xl border border-dashed p-6 text-center cursor-pointer transition"
            >
                <input
                    id="uploadFileInput"
                    x-ref="docFile"
                    type="file"
                    wire:model="uploadFile"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="sr-only"
                />
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-surface border border-line text-ink-muted mb-2.5">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                </span>
                @if ($uploadFile)
                    <p class="text-sm font-bold text-ink">{{ $uploadFile->getClientOriginalName() }}</p>
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-0.5 tabular-nums">
                        Siap diunggah ({{ round($uploadFile->getSize() / 1024, 1) }} KB) &mdash; klik untuk mengganti file
                    </p>
                @else
                    <p class="text-sm font-semibold text-ink">Pilih atau seret berkas ke sini</p>
                    <p class="text-xs text-ink-muted mt-0.5">Format PDF, JPG, atau PNG &middot; Maksimal 5 MB</p>
                @endif
            </label>
            @error('uploadFile') <span class="text-xs text-rose-600 dark:text-rose-400 block">{{ $message }}</span> @enderror

            <div x-show="isUploading" x-cloak class="space-y-1.5">
                <div class="flex justify-between text-xs text-ink-muted tabular-nums">
                    <span>Mengunggah ke penyimpanan privat...</span>
                    <span x-text="progress + '%'"></span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-surface-muted overflow-hidden">
                    <div class="h-full rounded-full bg-accent transition-[width] duration-150" :style="`width: ${progress}%`"></div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary text-xs px-5 w-full sm:w-auto">
                    Unggah Berkas Sekarang
                </button>
            </div>
        </form>
    </section>

    {{-- Uploaded Documents List with Status Filter --}}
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
            {{-- Desktop Table --}}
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
                                        {{ $doc->documentable->full_name }} ({{ $doc->documentable->team->display_name }})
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
                                    <a href="{{ route('documents.download', $doc) }}" class="font-semibold text-accent hover:underline">
                                        Unduh
                                    </a>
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

            {{-- Mobile Cards --}}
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
                                        {{ $doc->documentable->full_name }}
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
                    $completePlayers = $t->players->filter(function ($p): bool {
                        $types = $p->documents->pluck('type')->all();

                        return in_array(App\Enums\DocumentType::BIRTH_CERT, $types, true)
                            && in_array(App\Enums\DocumentType::REPORT_CARD, $types, true);
                    })->count();
                    $allReady = $totalPlayers > 0 && $completePlayers === $totalPlayers;
                @endphp
                <div class="py-3.5 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm text-ink">{{ $t->display_name }}</span>
                            <x-ui.badge :tone="$t->status === App\Enums\TeamStatus::DRAFT ? 'warning' : 'success'" :dot="true">
                                {{ $t->status->label() }}
                            </x-ui.badge>
                        </div>
                        <p class="text-xs text-ink-muted mt-1 tabular-nums">
                            Kelengkapan berkas wajib pemain: <strong class="{{ $allReady ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $completePlayers }} / {{ $totalPlayers }} pemain</strong>
                        </p>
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
                            class="btn-primary text-xs px-5 shrink-0"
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
