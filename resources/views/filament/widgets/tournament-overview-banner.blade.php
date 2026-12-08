<x-filament-widgets::widget>
    <div class="rounded-[18px] bg-white dark:bg-zinc-900 border border-zinc-950/8 dark:border-white/8 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 dark:bg-primary-950/60 border border-primary-200/70 dark:border-primary-800/60 px-2.5 py-0.5 text-[11px] font-bold text-primary-700 dark:text-primary-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-primary-500"></span>
                        Pusat Komando Panitia
                    </span>
                    @if ($deadlineDate)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-zinc-100 dark:bg-zinc-800 px-2.5 py-0.5 text-[11px] font-semibold text-zinc-700 dark:text-zinc-300 tabular-nums">
                            {{ $deadlineLabel }}: {{ $deadlineDate }}
                            @if ($daysLeft !== null)
                                &middot; H-{{ $daysLeft }}
                            @endif
                        </span>
                    @endif
                </div>

                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-zinc-950 dark:text-white">
                    {{ $tournament?->name ?? 'Basketball Jamboree Kaina Indonesia 2027' }}
                </h2>
                <p class="text-xs sm:text-sm text-zinc-500 dark:text-zinc-400">
                    Halo, <strong class="text-zinc-800 dark:text-zinc-200 font-semibold">{{ $userName }}</strong> &mdash;
                    {{ $tournament?->venue ?? 'GOR Darma Ayu, Kabupaten Indramayu' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a
                    href="{{ $teamVerificationUrl }}"
                    wire:navigate
                    class="fi-btn inline-flex items-center gap-2 rounded-xl bg-primary-600 hover:bg-primary-500 px-4 py-2.5 text-xs font-semibold text-white shadow-xs"
                >
                    <x-heroicon-o-check-badge class="w-4 h-4" />
                    Verifikasi Tim
                </a>
                <a
                    href="{{ $paymentUrl }}"
                    wire:navigate
                    class="fi-btn inline-flex items-center gap-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 px-4 py-2.5 text-xs font-semibold text-zinc-800 dark:text-zinc-100"
                >
                    <x-heroicon-o-banknotes class="w-4 h-4" />
                    Cek Pembayaran
                </a>
                <a
                    href="{{ $simulationUrl }}"
                    wire:navigate
                    class="fi-btn inline-flex items-center gap-2 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 hover:bg-zinc-50 dark:hover:bg-zinc-800 px-4 py-2.5 text-xs font-semibold text-zinc-700 dark:text-zinc-200"
                >
                    <x-heroicon-o-calculator class="w-4 h-4" />
                    Simulasi Tagihan
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
