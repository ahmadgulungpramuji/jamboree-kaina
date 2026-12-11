<div class="space-y-6">
    @if ($stepLocks['roster'] ?? false)
        <x-ui.empty-state
            title="Tahap 2 Terkunci"
            description="Lengkapi dan simpan Formulir Konfirmasi Keikutsertaan (LOI) pada Tahap 1 terlebih dahulu untuk membuka pengisian roster tim."
        >
            <x-slot:icon>
                <svg class="h-5 w-5 text-ink-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
            </x-slot:icon>
            <button wire:click="setTab('loi')" type="button" class="btn-primary text-xs px-5">
                Kembali ke Tahap 1 (LOI)
            </button>
        </x-ui.empty-state>
    @elseif ($registration->teams->isEmpty())
        <x-ui.empty-state
            title="Belum Ada Tim Terdaftar"
            description="Pilih kategori tim pada Tahap 1 (Konfirmasi LOI) terlebih dahulu sebelum mengisi susunan pemain dan ofisial."
        >
            <button wire:click="setTab('loi')" type="button" class="btn-primary text-xs px-5">
                Ke Tahap Konfirmasi LOI
            </button>
        </x-ui.empty-state>
    @else
        {{-- Team Selector Pills --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span class="text-xs font-bold uppercase tracking-wider text-ink-subtle">Pilih Tim Kategori</span>
            <div class="snap-strip gap-2 pb-1">
                @foreach ($registration->teams as $team)
                    @php
                        $isCurrentTeam = $selectedTeam?->id === $team->id;
                    @endphp
                    <button
                        wire:click="selectTeam({{ $team->id }})"
                        type="button"
                        class="pressable inline-flex items-center gap-2 min-h-[42px] px-4 rounded-xl text-xs font-bold border transition {{ $isCurrentTeam ? 'bg-accent text-accent-fg border-accent shadow-xs' : 'bg-surface border-line text-ink-muted hover:text-ink' }}"
                    >
                        <span>{{ $team->display_name }}</span>
                        <span class="rounded-md px-1.5 py-0.5 text-[10px] tabular-nums {{ $isCurrentTeam ? 'bg-black/15 text-accent-fg' : 'bg-surface-muted text-ink-muted' }}">
                            {{ $team->players->count() }}/{{ $team->category->max_players }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        @if ($selectedTeam)
            @php
                $playerCount = $selectedTeam->players->count();
                $minPlayers = $selectedTeam->category->min_players;
                $maxPlayers = max(1, $selectedTeam->category->max_players);
                $playerProgress = min(100, (int) round(($playerCount / $maxPlayers) * 100));
                $isDraft = $selectedTeam->status === \App\Enums\TeamStatus::DRAFT;
                $playersWithPhoto = $selectedTeam->players->filter(fn ($p) => $p->documents->contains('type', \App\Enums\DocumentType::PHOTO));
                $playersMissingPhoto = $selectedTeam->players->reject(fn ($p) => $p->documents->contains('type', \App\Enums\DocumentType::PHOTO));
                $missingPhotoNames = $playersMissingPhoto->map(fn ($p) => '#'.$p->jersey_number.' '.$p->full_name)->implode(', ');
                $canLockRoster = $playerCount >= $minPlayers && $playersMissingPhoto->isEmpty();
            @endphp

            {{-- Active Team Status & Action Header --}}
            <section class="surface-card rounded-[20px] p-5 sm:p-6 space-y-5">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-extrabold text-ink">{{ $selectedTeam->display_name }}</h2>
                            <x-ui.badge :tone="match ($selectedTeam->status->color()) { 'success' => 'success', 'danger' => 'danger', 'gray' => 'neutral', 'info' => 'accent', default => 'warning' }" :dot="true">
                                {{ $selectedTeam->status->label() }}
                            </x-ui.badge>
                        </div>
                        <p class="text-xs text-ink-muted tabular-nums">
                            Rentang lahir: {{ $selectedTeam->category->min_birth_date ? $selectedTeam->category->min_birth_date->format('d/m/Y') : '-' }} s/d {{ $selectedTeam->category->max_birth_date ? $selectedTeam->category->max_birth_date->format('d/m/Y') : '-' }}
                            &middot; Ketentuan: <strong class="text-ink">{{ $selectedTeam->category->eligibility_strictness->label() }}</strong>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($selectedTeam->players->isNotEmpty())
                            <a href="{{ route('teams.roster_pdf', $selectedTeam) }}" target="_blank" class="btn-secondary text-xs px-4">
                                <svg class="w-4 h-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                Cetak Roster PDF
                            </a>
                        @endif

                        @if ($isDraft && $playerCount >= $minPlayers)
                            <button
                                type="button"
                                @disabled($playersMissingPhoto->isNotEmpty())
                                @if ($playersMissingPhoto->isEmpty())
                                    wire:click="setTab('documents')"
                                @endif
                                class="btn-primary text-xs px-5 disabled:opacity-50 disabled:cursor-not-allowed"
                                title="{{ $playersMissingPhoto->isNotEmpty() ? 'Lengkapi foto profil semua pemain terlebih dahulu' : '' }}"
                            >
                                Lanjut ke Berkas Keabsahan (Tahap 3) &rarr;
                            </button>
                        @endif
                    </div>
                </div>

                @if ($selectedTeam->status === \App\Enums\TeamStatus::REJECTED)
                    <div class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-4 text-xs sm:text-sm text-rose-800 dark:text-rose-200 space-y-1" role="alert">
                        <p class="font-bold">Tim ini ditolak panitia</p>
                        @if ($selectedTeam->review_reason)
                            <p>Catatan panitia: {{ $selectedTeam->review_reason }}</p>
                        @endif
                        <p>Perbaiki berkas yang ditolak di Tahap 3, lalu hubungi panitia agar tim dibuka kembali dan dapat diserahkan ulang.</p>
                    </div>
                @elseif ($isDraft && $selectedTeam->review_reason)
                    <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-xs sm:text-sm text-amber-800 dark:text-amber-200 space-y-1" role="status">
                        <p class="font-bold">Tim ini dibuka kembali oleh panitia</p>
                        <p>Catatan penolakan sebelumnya: {{ $selectedTeam->review_reason }}</p>
                        <p>Perbaiki roster dan berkas yang ditolak, lalu kunci &amp; serahkan ulang di Tahap 3.</p>
                    </div>
                @endif

                {{-- Roster Progress Bar --}}
                <div class="pt-4 border-t border-line space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-ink-muted">Kelengkapan Pemain (Min. {{ $minPlayers }}, Maks. {{ $maxPlayers }})</span>
                        <span class="font-bold tabular-nums {{ $playerCount >= $minPlayers ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                            {{ $playerCount }} / {{ $maxPlayers }} Pemain
                        </span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-surface-muted overflow-hidden">
                        <div class="h-full rounded-full transition-[width] duration-300 {{ $playerCount >= $minPlayers ? 'bg-emerald-500' : 'bg-accent' }}" style="width: {{ $playerProgress }}%"></div>
                    </div>
                    <p class="text-xs text-ink-muted tabular-nums">
                        Foto profil: <strong class="{{ $playersMissingPhoto->isEmpty() ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $playersWithPhoto->count() }}/{{ $playerCount }} pemain</strong>
                        &mdash; wajib lengkap sebelum roster dikunci.
                    </p>
                </div>

                @if ($isDraft && $playersMissingPhoto->isNotEmpty())
                    <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-xs text-amber-800 dark:text-amber-300 space-y-1" role="alert">
                        <p class="font-bold">Foto profil belum lengkap</p>
                        <p>Unggah foto untuk pemain berikut agar roster bisa dikunci: {{ $missingPhotoNames }}.</p>
                    </div>
                @endif
            </section>

            {{-- Validation Errors on Submit --}}
            @if ($errors->has('players') || $errors->has('officials') || $errors->has('jersey_number') || $errors->has('nisn') || $errors->has('eligibility'))
                <div class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-4 text-xs text-rose-700 dark:text-rose-300 space-y-1" role="alert">
                    @error('players') <div>&bull; {{ $message }}</div> @enderror
                    @error('officials') <div>&bull; {{ $message }}</div> @enderror
                    @error('jersey_number') <div>&bull; {{ $message }}</div> @enderror
                    @error('nisn') <div>&bull; {{ $message }}</div> @enderror
                    @error('eligibility') <div>&bull; {{ $message }}</div> @enderror
                </div>
            @endif

            {{-- Players List (Table on md+, Cards on Mobile) --}}
            <section class="surface-card rounded-[20px] overflow-hidden">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 sm:px-6 border-b border-line">
                    <div>
                        <h3 class="text-base font-bold text-ink">Susunan Pemain</h3>
                        <p class="text-xs text-ink-muted">Nomor punggung tidak boleh ganda dalam satu tim.</p>
                    </div>
                    @if ($isDraft)
                        @if ($playerCount >= $maxPlayers)
                            <span class="inline-flex items-center gap-1.5 rounded-xl bg-surface-muted border border-line px-3.5 py-2 text-xs font-semibold text-ink-muted">
                                Roster Penuh ({{ $playerCount }}/{{ $maxPlayers }})
                            </span>
                        @else
                            <button
                                type="button"
                                @click="window.dispatchEvent(new CustomEvent('open-sheet', { detail: 'add-player' }))"
                                class="btn-primary text-xs px-4 w-full sm:w-auto"
                            >
                                + Tambah Pemain
                            </button>
                        @endif
                    @endif
                </div>

                @if ($selectedTeam->players->isEmpty())
                    <div class="p-6">
                        <x-ui.empty-state
                            title="Belum Ada Pemain di Roster"
                            description="Tambahkan minimal {{ $minPlayers }} pemain untuk tim {{ $selectedTeam->display_name }}."
                        />
                    </div>
                @else
                    {{-- Desktop Table --}}
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-line text-ink-subtle uppercase tracking-wider text-[11px] font-semibold bg-surface-muted/40">
                                    <th class="py-3 pl-6 pr-3">No.</th>
                                    <th class="py-3 px-3">Nama Pemain</th>
                                    <th class="py-3 px-3">NISN</th>
                                    <th class="py-3 px-3">TTL</th>
                                    <th class="py-3 px-3">Kelas</th>
                                    <th class="py-3 px-3">Posisi</th>
                                    <th class="py-3 px-3">Foto Profil</th>
                                    <th class="py-3 px-3">Berkas</th>
                                    <th class="py-3 pl-3 pr-6 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($selectedTeam->players as $p)
                                    <tr class="hover:bg-surface-muted/40 transition">
                                        <td class="py-3.5 pl-6 pr-3">
                                            <span class="inline-flex h-7 min-w-[2rem] items-center justify-center rounded-lg bg-surface-muted border border-line font-extrabold text-ink tabular-nums px-1.5">
                                                #{{ $p->jersey_number }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-3">
                                            <span class="font-bold text-ink">{{ $p->full_name }}</span>
                                            @if ($p->is_loan_player)
                                                <x-ui.badge tone="info" class="ml-1.5">Pinjam</x-ui.badge>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-3 font-mono text-ink-muted tabular-nums">{{ $p->nisn }}</td>
                                        <td class="py-3.5 px-3 text-ink-muted tabular-nums">{{ $p->birth_place }}, {{ $p->birth_date->format('d/m/Y') }}</td>
                                        <td class="py-3.5 px-3 text-ink-muted">{{ $p->grade }}</td>
                                        <td class="py-3.5 px-3 text-ink-muted">{{ $p->position?->label() ?? '—' }}</td>
                                        <td class="py-3.5 px-3 tabular-nums">
                                            @php $photoDoc = $p->documents->firstWhere('type', \App\Enums\DocumentType::PHOTO); @endphp
                                            @if ($photoDoc)
                                                <span class="inline-flex items-center gap-1.5">
                                                    <img src="{{ route('documents.preview', $photoDoc) }}" alt="Foto {{ $p->full_name }}" class="h-8 w-8 rounded-full object-cover border border-line">
                                                    <x-ui.badge tone="success">Ada</x-ui.badge>
                                                </span>
                                            @else
                                                <x-ui.badge tone="warning">Belum</x-ui.badge>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-3 tabular-nums">
                                            @php $berkasCount = $p->documents->reject(fn ($d) => $d->type === \App\Enums\DocumentType::PHOTO)->count(); @endphp
                                            <x-ui.badge :tone="$berkasCount > 0 ? 'success' : 'neutral'">
                                                {{ $berkasCount }} berkas
                                            </x-ui.badge>
                                        </td>
                                        <td class="py-3.5 pl-3 pr-6 text-right">
                                            @if ($isDraft)
                                                <button
                                                    type="button"
                                                    wire:click="openPhotoSheet({{ $p->id }})"
                                                    class="pressable text-xs font-semibold text-accent hover:underline px-2 py-1"
                                                >
                                                    {{ $photoDoc ? 'Ganti Foto' : 'Unggah Foto' }}
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="window.dispatchEvent(new CustomEvent('open-confirm', {
                                                        detail: {
                                                            title: 'Hapus Pemain?',
                                                            message: 'Data {{ addslashes($p->full_name) }} (#{{ $p->jersey_number }}) akan dihapus dari roster tim.',
                                                            confirmLabel: 'Hapus Pemain',
                                                            tone: 'danger',
                                                            onConfirm: () => $wire.deletePlayer({{ $p->id }})
                                                        }
                                                    }))"
                                                    class="pressable text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline px-2 py-1"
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

                    {{-- Mobile Cards (per DESIGN.md) --}}
                    <div class="md:hidden divide-y divide-line">
                        @foreach ($selectedTeam->players as $p)
                            @php $photoDoc = $p->documents->firstWhere('type', \App\Enums\DocumentType::PHOTO); $berkasCount = $p->documents->reject(fn ($d) => $d->type === \App\Enums\DocumentType::PHOTO)->count(); @endphp
                            <div class="p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if ($photoDoc)
                                            <img src="{{ route('documents.preview', $photoDoc) }}" alt="Foto {{ $p->full_name }}" class="h-10 w-10 shrink-0 rounded-xl object-cover border border-line">
                                        @else
                                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-muted border border-line text-sm font-extrabold text-ink tabular-nums">
                                                #{{ $p->jersey_number }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-ink truncate">{{ $p->full_name }}</p>
                                            <p class="text-xs text-ink-muted font-mono tabular-nums">NISN {{ $p->nisn }}</p>
                                        </div>
                                    </div>
                                    @if ($isDraft)
                                        <button
                                            type="button"
                                            @click="window.dispatchEvent(new CustomEvent('open-confirm', {
                                                detail: {
                                                    title: 'Hapus Pemain?',
                                                    message: 'Data {{ addslashes($p->full_name) }} akan dihapus dari roster tim.',
                                                    confirmLabel: 'Hapus',
                                                    tone: 'danger',
                                                    onConfirm: () => $wire.deletePlayer({{ $p->id }})
                                                }
                                            }))"
                                            class="pressable min-h-[36px] px-2.5 rounded-lg text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-500/10"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted tabular-nums">
                                    <span>{{ $p->birth_place }}, {{ $p->birth_date->format('d/m/Y') }}</span>
                                    <span>&middot;</span>
                                    <span>Kelas {{ $p->grade }}</span>
                                    @if ($p->position)
                                        <span>&middot;</span>
                                        <span>{{ $p->position->label() }}</span>
                                    @endif
                                    @if ($p->is_loan_player)
                                        <x-ui.badge tone="info">Pinjam</x-ui.badge>
                                    @endif
                                    <x-ui.badge :tone="$berkasCount > 0 ? 'success' : 'neutral'">{{ $berkasCount }} berkas</x-ui.badge>
                                    <x-ui.badge :tone="$photoDoc ? 'success' : 'warning'">Foto: {{ $photoDoc ? 'Ada' : 'Belum' }}</x-ui.badge>
                                </div>
                                @if ($isDraft)
                                    <button
                                        type="button"
                                        wire:click="openPhotoSheet({{ $p->id }})"
                                        class="pressable min-h-[36px] px-3 rounded-lg text-xs font-semibold text-accent bg-accent-soft"
                                    >
                                        {{ $photoDoc ? 'Ganti Foto' : 'Unggah Foto' }}
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Officials List (Table on md+, Cards on Mobile) --}}
            <section class="surface-card rounded-[20px] overflow-hidden">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 sm:px-6 border-b border-line">
                    <div>
                        <h3 class="text-base font-bold text-ink">Ofisial Tim (Pelatih &amp; Manajer)</h3>
                        <p class="text-xs text-ink-muted tabular-nums">{{ $selectedTeam->officials->count() }} dari maksimal {{ $selectedTeam->category->max_officials }} ofisial.</p>
                    </div>
                    @if ($isDraft)
                        <button
                            type="button"
                            @click="window.dispatchEvent(new CustomEvent('open-sheet', { detail: 'add-official' }))"
                            class="btn-secondary text-xs px-4 w-full sm:w-auto"
                        >
                            + Tambah Ofisial
                        </button>
                    @endif
                </div>

                @if ($selectedTeam->officials->isEmpty())
                    <div class="p-6">
                        <x-ui.empty-state
                            title="Belum Ada Ofisial Tim"
                            description="Tambahkan pelatih kepala, asisten pelatih, atau manajer tim."
                        />
                    </div>
                @else
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-line text-ink-subtle uppercase tracking-wider text-[11px] font-semibold bg-surface-muted/40">
                                    <th class="py-3 pl-6 pr-3">Peran</th>
                                    <th class="py-3 px-3">Nama Lengkap</th>
                                    <th class="py-3 px-3">Nomor HP</th>
                                    <th class="py-3 px-3">Lisensi Kepelatihan</th>
                                    <th class="py-3 pl-3 pr-6 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($selectedTeam->officials as $off)
                                    <tr class="hover:bg-surface-muted/40 transition">
                                        <td class="py-3.5 pl-6 pr-3 font-bold text-ink">{{ $off->role->label() }}</td>
                                        <td class="py-3.5 px-3 font-medium text-ink">{{ $off->full_name }}</td>
                                        <td class="py-3.5 px-3 text-ink-muted tabular-nums">{{ $off->phone }}</td>
                                        <td class="py-3.5 px-3 text-ink-muted">{{ $off->license ?? '—' }}</td>
                                        <td class="py-3.5 pl-3 pr-6 text-right">
                                            @if ($isDraft)
                                                <button
                                                    type="button"
                                                    @click="window.dispatchEvent(new CustomEvent('open-confirm', {
                                                        detail: {
                                                            title: 'Hapus Ofisial?',
                                                            message: 'Ofisial {{ addslashes($off->full_name) }} akan dihapus dari tim.',
                                                            confirmLabel: 'Hapus Ofisial',
                                                            tone: 'danger',
                                                            onConfirm: () => $wire.deleteOfficial({{ $off->id }})
                                                        }
                                                    }))"
                                                    class="pressable text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline px-2 py-1"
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
                        @foreach ($selectedTeam->officials as $off)
                            <div class="p-4 flex items-start justify-between gap-3">
                                <div class="space-y-1 min-w-0">
                                    <x-ui.badge tone="neutral">{{ $off->role->label() }}</x-ui.badge>
                                    <p class="text-sm font-bold text-ink truncate">{{ $off->full_name }}</p>
                                    <p class="text-xs text-ink-muted tabular-nums">{{ $off->phone }} &middot; Lisensi: {{ $off->license ?? '—' }}</p>
                                </div>
                                @if ($isDraft)
                                    <button
                                        type="button"
                                        @click="window.dispatchEvent(new CustomEvent('open-confirm', {
                                            detail: {
                                                title: 'Hapus Ofisial?',
                                                message: 'Ofisial {{ addslashes($off->full_name) }} akan dihapus dari tim.',
                                                confirmLabel: 'Hapus',
                                                tone: 'danger',
                                                onConfirm: () => $wire.deleteOfficial({{ $off->id }})
                                            }
                                        }))"
                                        class="pressable min-h-[36px] px-2.5 rounded-lg text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-500/10 shrink-0"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Sheet Modal: Add Player --}}
            @if ($isDraft)
                <x-ui.sheet-modal
                    name="add-player"
                    title="Tambah Pemain ke Roster"
                    :subtitle="'Tim ' . $selectedTeam->display_name"
                >
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label for="player_full_name" class="block text-xs font-semibold text-ink mb-1.5">Nama Lengkap Pemain</label>
                                <input id="player_full_name" type="text" wire:model="player_full_name" class="input-field" placeholder="Sesuai akta/kartu pelajar">
                                @error('player_full_name') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="player_nisn" class="block text-xs font-semibold text-ink mb-1.5">NISN (10 Digit)</label>
                                <input id="player_nisn" type="text" inputmode="numeric" wire:model="player_nisn" class="input-field tabular-nums" placeholder="00xxxxxxxx">
                                @error('player_nisn') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="player_jersey_number" class="block text-xs font-semibold text-ink mb-1.5">Nomor Punggung (0–99)</label>
                                <input id="player_jersey_number" type="number" min="0" max="99" inputmode="numeric" wire:model="player_jersey_number" class="input-field tabular-nums" placeholder="23">
                                @error('player_jersey_number') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="player_birth_place" class="block text-xs font-semibold text-ink mb-1.5">Tempat Lahir</label>
                                <input id="player_birth_place" type="text" wire:model="player_birth_place" class="input-field" placeholder="Kota/Kabupaten">
                                @error('player_birth_place') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="player_birth_date" class="block text-xs font-semibold text-ink mb-1.5">Tanggal Lahir</label>
                                <input id="player_birth_date" type="date" wire:model="player_birth_date" class="input-field">
                                @error('player_birth_date') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="player_grade" class="block text-xs font-semibold text-ink mb-1.5">Kelas</label>
                                <input id="player_grade" type="text" wire:model="player_grade" class="input-field" placeholder="Mis. 10 SMA">
                                @error('player_grade') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="player_position" class="block text-xs font-semibold text-ink mb-1.5">Posisi Bermain</label>
                                <select id="player_position" wire:model="player_position" class="input-field">
                                    <option value="">Pilih Posisi</option>
                                    @foreach (App\Enums\PlayerPosition::cases() as $pos)
                                        <option value="{{ $pos->value }}">{{ $pos->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="player_photo" class="block text-xs font-semibold text-ink mb-1.5">Foto Profil Pemain (Opsional)</label>
                            <input id="player_photo" type="file" accept=".jpg,.jpeg,.png" wire:model="player_photo" class="input-field">
                            <p class="text-[11px] text-ink-muted mt-1">JPG/PNG maks. 2 MB. Boleh dikosongkan saat input, tetapi wajib dilengkapi sebelum roster dikunci.</p>
                            @if ($player_photo)
                                <div class="mt-2 flex items-center gap-2.5">
                                    <img src="{{ $player_photo->temporaryUrl() }}" alt="Pratinjau foto pemain" class="h-12 w-12 rounded-full object-cover border border-line">
                                    <span class="text-xs text-ink-muted truncate">{{ $player_photo->getClientOriginalName() }}</span>
                                </div>
                            @endif
                            @error('player_photo') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <label class="inline-flex items-center gap-2.5 cursor-pointer select-none min-h-[40px]">
                            <input type="checkbox" wire:model="player_is_loan" class="h-4 w-4 rounded border-line-strong accent-accent">
                            <span class="text-xs font-medium text-ink">Tandai sebagai pemain pinjaman</span>
                        </label>

                        <div class="pt-3 border-t border-line flex justify-end gap-2.5">
                            <button type="button" @click="open = false" class="btn-secondary text-xs">Batal</button>
                            <button wire:click="addPlayer" type="button" class="btn-primary text-xs px-5">
                                Simpan Pemain
                            </button>
                        </div>
                    </div>
                </x-ui.sheet-modal>

                {{-- Sheet Modal: Player Profile Photo --}}
                @php
                    $photoPlayer = $photoTargetPlayerId ? $selectedTeam->players->firstWhere('id', $photoTargetPlayerId) : null;
                    $currentPhoto = $photoPlayer?->documents->firstWhere('type', \App\Enums\DocumentType::PHOTO);
                @endphp
                <x-ui.sheet-modal
                    name="player-photo"
                    title="Foto Profil Pemain"
                    :subtitle="$photoPlayer ? '#'.$photoPlayer->jersey_number.' '.$photoPlayer->full_name : 'Pilih pemain'"
                >
                    <div class="space-y-4">
                        @if ($currentPhoto)
                            <div class="flex items-center gap-3">
                                <img src="{{ route('documents.preview', $currentPhoto) }}" alt="Foto profil saat ini" class="h-16 w-16 rounded-2xl object-cover border border-line">
                                <p class="text-xs text-ink-muted">Foto saat ini tersimpan aman di penyimpanan privat. Unggah foto baru untuk menggantinya.</p>
                            </div>
                        @elseif ($photoPlayer)
                            <p class="text-xs text-amber-700 dark:text-amber-300">Pemain ini belum memiliki foto profil. Unggah foto agar roster dapat dikunci.</p>
                        @endif

                        <div>
                            <label for="player_photo_file" class="block text-xs font-semibold text-ink mb-1.5">Pilih Foto Baru (JPG/PNG, maks. 2 MB)</label>
                            <input id="player_photo_file" type="file" accept=".jpg,.jpeg,.png" wire:model="playerPhotoFile" class="input-field">
                            @if ($playerPhotoFile)
                                <div class="mt-2 flex items-center gap-2.5">
                                    <img src="{{ $playerPhotoFile->temporaryUrl() }}" alt="Pratinjau foto baru" class="h-12 w-12 rounded-full object-cover border border-line">
                                    <span class="text-xs text-ink-muted truncate">{{ $playerPhotoFile->getClientOriginalName() }}</span>
                                </div>
                            @endif
                            @error('playerPhotoFile') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                            @error('photoTargetPlayerId') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="pt-3 border-t border-line flex flex-wrap justify-between gap-2.5">
                            @if ($currentPhoto)
                                <button wire:click="removePlayerPhoto" type="button" class="btn-secondary text-xs text-rose-600 dark:text-rose-400">Hapus Foto</button>
                            @else
                                <span></span>
                            @endif
                            <div class="flex gap-2.5">
                                <button type="button" @click="open = false" class="btn-secondary text-xs">Batal</button>
                                <button wire:click="savePlayerPhoto" type="button" class="btn-primary text-xs px-5">
                                    Simpan Foto
                                </button>
                            </div>
                        </div>
                    </div>
                </x-ui.sheet-modal>

                {{-- Sheet Modal: Add Official --}}
                <x-ui.sheet-modal
                    name="add-official"
                    title="Tambah Ofisial Tim"
                    :subtitle="'Tim ' . $selectedTeam->display_name"
                >
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="official_role" class="block text-xs font-semibold text-ink mb-1.5">Peran / Jabatan</label>
                                <select id="official_role" wire:model="official_role" class="input-field">
                                    @foreach (App\Enums\OfficialRole::cases() as $role)
                                        <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="official_name" class="block text-xs font-semibold text-ink mb-1.5">Nama Lengkap</label>
                                <input id="official_name" type="text" wire:model="official_name" class="input-field" placeholder="Nama lengkap ofisial">
                                @error('official_name') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="official_phone" class="block text-xs font-semibold text-ink mb-1.5">Nomor HP / WhatsApp</label>
                                <input id="official_phone" type="tel" inputmode="tel" wire:model="official_phone" class="input-field" placeholder="08xxxxxxxxxx">
                                @error('official_phone') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="official_license" class="block text-xs font-semibold text-ink mb-1.5">Lisensi Kepelatihan (Opsional)</label>
                                <input id="official_license" type="text" wire:model="official_license" class="input-field" placeholder="Lisensi B / C">
                            </div>
                        </div>

                        <div class="pt-3 border-t border-line flex justify-end gap-2.5">
                            <button type="button" @click="open = false" class="btn-secondary text-xs">Batal</button>
                            <button wire:click="addOfficial" type="button" class="btn-primary text-xs px-5">
                                Simpan Ofisial
                            </button>
                        </div>
                    </div>
                </x-ui.sheet-modal>
            @endif
        @endif
    @endif
</div>
