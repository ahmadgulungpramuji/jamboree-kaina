<x-filament-widgets::widget>
    <div
        x-data="{ tab: 'teams' }"
        class="rounded-[18px] bg-white dark:bg-zinc-900 border border-zinc-950/8 dark:border-white/8 overflow-hidden shadow-xs h-full flex flex-col"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-zinc-950/8 dark:border-white/8">
            <div>
                <h3 class="text-sm font-bold text-zinc-950 dark:text-white">Antrian Menunggu Tindakan</h3>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Roster dan bukti bayar terbaru</p>
            </div>

            <div class="inline-flex items-center gap-1 rounded-xl bg-zinc-100 dark:bg-zinc-800 p-1">
                <button
                    type="button"
                    @click="tab = 'teams'"
                    :class="tab === 'teams' ? 'bg-white dark:bg-zinc-900 text-zinc-950 dark:text-white shadow-xs' : 'text-zinc-500 dark:text-zinc-400'"
                    class="rounded-lg px-2.5 py-1 text-xs font-semibold transition tabular-nums"
                >
                    Roster ({{ $pendingTeams->count() }})
                </button>
                <button
                    type="button"
                    @click="tab = 'payments'"
                    :class="tab === 'payments' ? 'bg-white dark:bg-zinc-900 text-zinc-950 dark:text-white shadow-xs' : 'text-zinc-500 dark:text-zinc-400'"
                    class="rounded-lg px-2.5 py-1 text-xs font-semibold transition tabular-nums"
                >
                    Transfer ({{ $pendingPayments->count() }})
                </button>
            </div>
        </div>

        <div class="p-5 flex-1">
            {{-- Pending Teams List --}}
            <div x-show="tab === 'teams'" class="space-y-3">
                @if ($pendingTeams->isEmpty())
                    <div class="rounded-xl border border-dashed border-zinc-200 dark:border-zinc-800 p-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                        Tidak ada roster tim yang menunggu verifikasi saat ini.
                    </div>
                @else
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($pendingTeams as $team)
                            <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-zinc-950 dark:text-white truncate">
                                        {{ $team->registration->school->name }}
                                    </p>
                                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">
                                        {{ $team->category->display_name }} &middot; Diperbarui {{ $team->updated_at->diffForHumans() }}
                                    </p>
                                </div>
                                <a href="{{ $teamUrl }}" wire:navigate class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline shrink-0">
                                    Tinjau &rarr;
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Pending Payments List --}}
            <div x-show="tab === 'payments'" x-cloak class="space-y-3">
                @if ($pendingPayments->isEmpty())
                    <div class="rounded-xl border border-dashed border-zinc-200 dark:border-zinc-800 p-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                        Tidak ada bukti pembayaran yang menunggu verifikasi saat ini.
                    </div>
                @else
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($pendingPayments as $payment)
                            <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-zinc-950 dark:text-white truncate">
                                        {{ $payment->invoice->registration->school->name }}
                                    </p>
                                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400 tabular-nums">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }} &middot; {{ $payment->sender_bank }}
                                    </p>
                                </div>
                                <a href="{{ $paymentUrl }}" wire:navigate class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline shrink-0">
                                    Verifikasi &rarr;
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
