<x-filament-panels::page>
    <div class="space-y-6">
        {{ $this->form }}

        @if ($this->tournament_id)
            @php
                $categories = \App\Models\Category::query()->where('tournament_id', $this->tournament_id)->get();
                $servicePackages = \App\Models\ServicePackage::query()
                    ->where('tournament_id', $this->tournament_id)
                    ->where('is_active', true)
                    ->get();
            @endphp

            <div class="rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-xs space-y-5">
                <div class="border-b border-gray-100 dark:border-gray-800 pb-4">
                    <h3 class="text-base font-bold text-gray-950 dark:text-white">Simulasikan Jumlah Tim per Kategori</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Atur jumlah tim yang dikirim sekolah untuk menguji perhitungan biaya dan aturan diskon multi-tim secara langsung.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($categories as $cat)
                        @php
                            $count = (int) ($team_counts[$cat->id] ?? 0);
                        @endphp
                        <div class="rounded-xl p-4 border transition {{ $count > 0 ? 'border-primary-500 bg-primary-50/40 dark:bg-primary-950/20' : 'border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-950/40' }} flex flex-col justify-between gap-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-gray-200/70 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                        {{ strtoupper($cat->level->value) }}
                                    </span>
                                    <h4 class="font-bold text-sm text-gray-950 dark:text-white mt-1.5">{{ $cat->displayName }}</h4>
                                </div>
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300 tabular-nums">
                                    Rp {{ number_format($cat->fee, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between pt-3 border-t border-gray-200/70 dark:border-gray-800">
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Jumlah tim</span>
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="decrementTeamCount({{ $cat->id }})"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-bold text-sm hover:bg-gray-50 dark:hover:bg-gray-700"
                                    >
                                        &minus;
                                    </button>
                                    <input
                                        type="number"
                                        min="0"
                                        max="5"
                                        wire:model.live.debounce.300ms="team_counts.{{ $cat->id }}"
                                        class="w-12 h-8 text-center text-sm font-bold tabular-nums border border-gray-300 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-950 dark:text-white"
                                    />
                                    <button
                                        type="button"
                                        wire:click="incrementTeamCount({{ $cat->id }})"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-bold text-sm hover:bg-gray-50 dark:hover:bg-gray-700"
                                    >
                                        +
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($servicePackages->isNotEmpty())
                <div class="rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-xs space-y-5">
                    <div class="border-b border-gray-100 dark:border-gray-800 pb-4">
                        <h3 class="text-base font-bold text-gray-950 dark:text-white">Simulasikan Paket Layanan Tambahan</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            Tambahkan perkiraan kebutuhan akomodasi, shuttle, atau konsumsi kontingen untuk melihat total proyeksi tagihan.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($servicePackages as $pkg)
                            @php
                                $pkgCount = (int) ($package_counts[$pkg->id] ?? 0);
                            @endphp
                            <div class="rounded-xl p-4 border transition {{ $pkgCount > 0 ? 'border-primary-500 bg-primary-50/40 dark:bg-primary-950/20' : 'border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-950/40' }} flex flex-col justify-between gap-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-gray-200/70 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                            {{ $pkg->type->label() }}
                                        </span>
                                        <h4 class="font-bold text-sm text-gray-950 dark:text-white mt-1.5">{{ $pkg->name }}</h4>
                                    </div>
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300 tabular-nums text-right">
                                        Rp {{ number_format($pkg->unit_price, 0, ',', '.') }}<br>
                                        <span class="text-[11px] font-normal text-gray-500">/ {{ $pkg->unit }}</span>
                                    </span>
                                </div>

                                <div class="flex items-center justify-between pt-3 border-t border-gray-200/70 dark:border-gray-800">
                                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Jumlah ({{ $pkg->unit }})</span>
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="decrementPackageCount({{ $pkg->id }})"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-bold text-sm hover:bg-gray-50 dark:hover:bg-gray-700"
                                        >
                                            &minus;
                                        </button>
                                        <input
                                            type="number"
                                            min="0"
                                            max="100"
                                            wire:model.live.debounce.300ms="package_counts.{{ $pkg->id }}"
                                            class="w-14 h-8 text-center text-sm font-bold tabular-nums border border-gray-300 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-950 dark:text-white"
                                        />
                                        <button
                                            type="button"
                                            wire:click="incrementPackageCount({{ $pkg->id }})"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-bold text-sm hover:bg-gray-50 dark:hover:bg-gray-700"
                                        >
                                            +
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($simulationResult && ($simulationResult['total_teams'] > 0 || $simulationResult['package_total'] > 0))
                <div class="rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-xs space-y-5">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-4">
                        <h3 class="text-base font-bold text-gray-950 dark:text-white">Hasil Proyeksi Tagihan</h3>
                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 tabular-nums">{{ $simulationResult['total_teams'] }} Tim Disimulasikan</span>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
                        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
                            <thead class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-950/60 border-b border-gray-200 dark:border-gray-800">
                                <tr>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3 text-right">Biaya Satuan</th>
                                    <th class="px-4 py-3 text-center">Jumlah Tim</th>
                                    <th class="px-4 py-3 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach ($simulationResult['items'] as $item)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-gray-950 dark:text-white">{{ $item['category_name'] }}</td>
                                        <td class="px-4 py-3 text-right tabular-nums">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-center font-bold tabular-nums">{{ $item['count'] }}</td>
                                        <td class="px-4 py-3 text-right font-semibold tabular-nums">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-950/40 text-sm">
                                <tr>
                                    <td colspan="3" class="px-4 py-2.5 text-right text-gray-600 dark:text-gray-400">Subtotal ({{ $simulationResult['total_teams'] }} Tim)</td>
                                    <td class="px-4 py-2.5 text-right font-semibold tabular-nums text-gray-950 dark:text-white">Rp {{ number_format($simulationResult['subtotal'], 0, ',', '.') }}</td>
                                </tr>

                                @if (!empty($simulationResult['discounts']))
                                    @foreach ($simulationResult['discounts'] as $disc)
                                        <tr class="text-emerald-600 dark:text-emerald-400">
                                            <td colspan="3" class="px-4 py-1.5 text-right text-xs">
                                                {{ $disc['name'] }} ({{ $disc['description'] }})
                                            </td>
                                            <td class="px-4 py-1.5 text-right font-semibold tabular-nums">- Rp {{ number_format($disc['amount'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="text-emerald-600 dark:text-emerald-400 font-bold">
                                        <td colspan="3" class="px-4 py-2 text-right">Total Potongan Diskon</td>
                                        <td class="px-4 py-2 text-right tabular-nums">- Rp {{ number_format($simulationResult['discount_total'], 0, ',', '.') }}</td>
                                    </tr>
                                @else
                                    <tr class="text-xs text-gray-500 italic">
                                        <td colspan="4" class="px-4 py-2 text-right">Belum memenuhi syarat minimal tim untuk diskon multi-tim.</td>
                                    </tr>
                                @endif

                                @if (!empty($simulationResult['package_items']))
                                    @foreach ($simulationResult['package_items'] as $pkgItem)
                                        <tr class="text-gray-700 dark:text-gray-300">
                                            <td colspan="3" class="px-4 py-1.5 text-right text-xs">
                                                Paket: {{ $pkgItem['name'] }} ({{ $pkgItem['count'] }} {{ $pkgItem['unit'] }} &times; Rp {{ number_format($pkgItem['unit_price'], 0, ',', '.') }})
                                            </td>
                                            <td class="px-4 py-1.5 text-right font-semibold tabular-nums">+ Rp {{ number_format($pkgItem['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                @endif

                                <tr class="border-t-2 border-gray-300 dark:border-gray-700 text-base font-extrabold">
                                    <td colspan="3" class="px-4 py-4 text-right text-gray-950 dark:text-white">Total Tagihan Akhir</td>
                                    <td class="px-4 py-4 text-right text-primary-600 dark:text-primary-400 tabular-nums">
                                        Rp {{ number_format($simulationResult['grand_total'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>
