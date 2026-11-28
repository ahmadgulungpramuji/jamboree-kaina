<x-filament-panels::page>
    <div class="space-y-6">
        {{ $this->form }}

        @if ($this->tournament_id)
            @php
                $categories = \App\Models\Category::query()->where('tournament_id', $this->tournament_id)->get();
            @endphp

            <div class="p-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Simulasikan Jumlah Tim per Kategori</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">Ubah jumlah tim di bawah untuk melihat kalkulasi biaya pendaftaran dan potongan diskon kontingen secara langsung.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($categories as $cat)
                        <div class="p-4 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200">
                                        {{ strtoupper($cat->level->value) }}
                                    </span>
                                    <h4 class="font-medium text-gray-900 dark:text-white mt-1">{{ $cat->displayName }}</h4>
                                </div>
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                    Rp {{ number_format($cat->fee, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="mt-3 flex items-center space-x-2">
                                <label class="text-xs text-gray-600 dark:text-gray-400">Jumlah Tim:</label>
                                <input
                                    type="number"
                                    min="0"
                                    max="5"
                                    wire:model.live.debounce.300ms="team_counts.{{ $cat->id }}"
                                    class="w-20 px-2 py-1 text-sm border border-gray-300 dark:border-gray-700 rounded bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-amber-500 focus:border-amber-500"
                                />
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($simulationResult && $simulationResult['total_teams'] > 0)
                <div class="p-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4">Hasil Rincian Proyeksi Tagihan</h3>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-100 dark:bg-gray-700 dark:text-gray-400">
                                <tr>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3 text-right">Biaya Satuan</th>
                                    <th class="px-4 py-3 text-center">Jumlah Tim</th>
                                    <th class="px-4 py-3 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($simulationResult['items'] as $item)
                                    <tr class="border-b dark:border-gray-700">
                                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $item['category_name'] }}</td>
                                        <td class="px-4 py-3 text-right">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-center font-bold">{{ $item['count'] }}</td>
                                        <td class="px-4 py-3 text-right font-medium">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="font-semibold text-gray-900 dark:text-white">
                                <tr class="border-t border-gray-300 dark:border-gray-600">
                                    <td colspan="3" class="px-4 py-3 text-right">Subtotal Biaya ({{ $simulationResult['total_teams'] }} Tim):</td>
                                    <td class="px-4 py-3 text-right">Rp {{ number_format($simulationResult['subtotal'], 0, ',', '.') }}</td>
                                </tr>

                                @if (!empty($simulationResult['discounts']))
                                    @foreach ($simulationResult['discounts'] as $disc)
                                        <tr class="text-emerald-600 dark:text-emerald-400">
                                            <td colspan="3" class="px-4 py-2 text-right">
                                                Potongan: {{ $disc['name'] }} <span class="text-xs">({{ $disc['description'] }})</span>
                                            </td>
                                            <td class="px-4 py-2 text-right">- Rp {{ number_format($disc['amount'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="text-emerald-600 dark:text-emerald-400 font-bold">
                                        <td colspan="3" class="px-4 py-2 text-right">Total Potongan Diskon:</td>
                                        <td class="px-4 py-2 text-right">- Rp {{ number_format($simulationResult['discount_total'], 0, ',', '.') }}</td>
                                    </tr>
                                @else
                                    <tr class="text-xs text-gray-500 italic">
                                        <td colspan="4" class="px-4 py-2 text-right">Belum memenuhi syarat minimal tim untuk diskon multi-tim.</td>
                                    </tr>
                                @endif

                                <tr class="text-base font-extrabold border-t-2 border-gray-900 dark:border-white">
                                    <td colspan="3" class="px-4 py-4 text-right">TOTAL TAGIHAN AKHIR:</td>
                                    <td class="px-4 py-4 text-right text-amber-600 dark:text-amber-400">
                                        Rp {{ number_format($simulationResult['final_total'], 0, ',', '.') }}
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
