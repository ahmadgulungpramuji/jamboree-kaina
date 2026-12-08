<div class="space-y-6">
    @if ($stepLocks['summary'] ?? false)
        <x-ui.empty-state
            title="Tahap 4 Terkunci"
            description="Unggah berkas keabsahan pada Tahap 3 terlebih dahulu sebelum melihat ringkasan tagihan dan melakukan pembayaran."
        >
            <x-slot:icon>
                <svg class="h-5 w-5 text-ink-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
            </x-slot:icon>
            <button wire:click="setTab('documents')" type="button" class="btn-primary text-xs px-5">
                Kembali ke Tahap 3 (Berkas)
            </button>
        </x-ui.empty-state>
    @else
    @php
        $invoice = $registration->latestInvoice;
    @endphp

    @if ($invoice)
        @php
            $remaining = max(0, $invoice->final_amount - $invoice->paid_amount);
            $paidPct = $invoice->final_amount > 0 ? min(100, (int) round(($invoice->paid_amount / $invoice->final_amount) * 100)) : 100;
            $invTone = match ($invoice->status->color()) {
                'success' => 'success',
                'info' => 'info',
                default => 'warning',
            };
        @endphp

        {{-- Official Invoice Card --}}
        <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b border-line">
                <div class="space-y-1.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-ink-subtle block">Faktur Tagihan Resmi</span>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-2xl font-extrabold font-mono text-ink tracking-tight">{{ $invoice->invoice_number }}</h2>
                        <x-ui.badge :tone="$invTone" :dot="true">{{ $invoice->status->label() }}</x-ui.badge>
                    </div>
                    <p class="text-xs text-ink-muted tabular-nums">
                        Diterbitkan {{ $invoice->issued_at->translatedFormat('d F Y') }} &middot; Batas bayar:
                        <strong class="text-ink">{{ $invoice->due_at ? $invoice->due_at->translatedFormat('d F Y') : '—' }}</strong>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="btn-secondary text-xs px-4">
                        <svg class="w-4 h-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Unduh Invoice PDF
                    </a>
                    @if ($invoice->status !== \App\Enums\InvoiceStatus::PAID)
                        <button
                            type="button"
                            @click="window.dispatchEvent(new CustomEvent('open-sheet', { detail: 'upload-payment' }))"
                            class="btn-primary text-xs px-4"
                        >
                            Unggah Bukti Bayar
                        </button>
                    @endif
                </div>
            </div>

            {{-- Payment Progress Strip --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-ink-muted">Progres Pelunasan</span>
                    <span class="font-bold text-ink tabular-nums">{{ $paidPct }}% terverifikasi</span>
                </div>
                <div class="h-2 w-full rounded-full bg-surface-muted overflow-hidden">
                    <div class="h-full rounded-full transition-[width] duration-300 {{ $remaining === 0 ? 'bg-emerald-500' : 'bg-accent' }}" style="width: {{ $paidPct }}%"></div>
                </div>
            </div>

            {{-- Invoice Snapshot Items --}}
            <div class="overflow-x-auto rounded-2xl border border-line">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-line text-ink-subtle uppercase tracking-wider text-[11px] font-semibold bg-surface-muted/40">
                            <th class="py-3 pl-4 pr-3">Deskripsi Item</th>
                            <th class="py-3 px-3 text-right">Harga Satuan</th>
                            <th class="py-3 px-3 text-center">Jumlah</th>
                            <th class="py-3 pl-3 pr-4 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td class="py-3.5 pl-4 pr-3 font-semibold text-ink">{{ $item->description }}</td>
                                <td class="py-3.5 px-3 text-right text-ink-muted tabular-nums">
                                    {{ $item->unit_price < 0 ? '- Rp ' . number_format(abs($item->unit_price), 0, ',', '.') : 'Rp ' . number_format($item->unit_price, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3 text-center text-ink-muted tabular-nums">{{ $item->quantity }}</td>
                                <td class="py-3.5 pl-3 pr-4 text-right font-bold tabular-nums {{ $item->subtotal < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-ink' }}">
                                    {{ $item->subtotal < 0 ? '- Rp ' . number_format(abs($item->subtotal), 0, ',', '.') : 'Rp ' . number_format($item->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Bank Account + Totals --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
                @if ($invoice->paymentAccount)
                    <div class="rounded-2xl border border-line bg-surface-muted/60 p-4 sm:p-5 space-y-2.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-ink-subtle block">Rekening Transfer Resmi</span>
                        <p class="text-xs font-semibold text-ink">{{ $invoice->paymentAccount->bank_name }}</p>
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-surface px-3.5 py-2.5">
                            <span class="text-base font-extrabold font-mono text-accent tabular-nums">{{ $invoice->paymentAccount->account_number }}</span>
                            <button
                                type="button"
                                data-copy="{{ $invoice->paymentAccount->account_number }}"
                                data-copy-toast="Nomor rekening berhasil disalin."
                                class="pressable inline-flex items-center gap-1.5 rounded-lg bg-surface-muted px-2.5 py-1.5 text-xs font-semibold text-ink hover:bg-line"
                            >
                                <span data-copy-label>Salin</span>
                            </button>
                        </div>
                        <p class="text-xs text-ink-muted">a.n. <strong class="text-ink">{{ $invoice->paymentAccount->account_holder }}</strong></p>
                    </div>
                @endif

                <div class="rounded-2xl border border-line bg-surface-muted/40 p-4 sm:p-5 space-y-2 text-xs">
                    <div class="flex justify-between text-ink-muted">
                        <span>Subtotal</span>
                        <span class="font-semibold text-ink tabular-nums">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if ($invoice->discount_total > 0)
                        <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                            <span>Potongan Diskon</span>
                            <span class="font-semibold tabular-nums">- Rp {{ number_format($invoice->discount_total, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="border-t border-line pt-2.5 flex justify-between text-sm font-extrabold text-ink">
                        <span>Total Tagihan</span>
                        <span class="text-accent tabular-nums">Rp {{ number_format($invoice->final_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-ink-muted">
                        <span>Telah Diverifikasi</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between font-bold {{ $remaining > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                        <span>Sisa Tagihan</span>
                        <span class="tabular-nums">Rp {{ number_format($remaining, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Sheet Modal: Upload Payment Proof --}}
        @if ($invoice->status !== \App\Enums\InvoiceStatus::PAID)
            <x-ui.sheet-modal
                name="upload-payment"
                title="Konfirmasi Pembayaran Transfer"
                :subtitle="'Faktur ' . $invoice->invoice_number"
            >
                <form wire:submit="uploadPaymentProofAction" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="payment_amount" class="block text-xs font-semibold text-ink mb-1.5">Nominal Transfer (Rp)</label>
                            <input id="payment_amount" type="number" inputmode="numeric" wire:model="payment_amount" class="input-field tabular-nums" placeholder="{{ $remaining > 0 ? $remaining : 1500000 }}">
                            @error('payment_amount') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="payment_sender_bank" class="block text-xs font-semibold text-ink mb-1.5">Bank Pengirim</label>
                            <input id="payment_sender_bank" type="text" wire:model="payment_sender_bank" class="input-field" placeholder="BCA / Mandiri / BNI">
                            @error('payment_sender_bank') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="payment_sender_name" class="block text-xs font-semibold text-ink mb-1.5">Nama Pemilik Rekening</label>
                            <input id="payment_sender_name" type="text" wire:model="payment_sender_name" class="input-field" placeholder="Nama pengirim di rekening">
                            @error('payment_sender_name') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="payment_reference" class="block text-xs font-semibold text-ink mb-1.5">Nomor Referensi (Opsional)</label>
                            <input id="payment_reference" type="text" wire:model="payment_reference" class="input-field" placeholder="No. referensi transfer">
                        </div>
                    </div>

                    <div>
                        <label for="paymentProofInput" class="block text-xs font-semibold text-ink mb-1.5">Bukti Transfer (PDF/JPG/PNG, Maks 5MB)</label>
                        <input id="paymentProofInput" type="file" wire:model="paymentProof" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-ink-muted file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-accent-soft file:text-accent">
                        @error('paymentProof') <span class="text-xs text-rose-600 dark:text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="pt-3 border-t border-line flex justify-end gap-2.5">
                        <button type="button" @click="open = false" class="btn-secondary text-xs">Batal</button>
                        <button type="submit" class="btn-primary text-xs px-5">Kirim Bukti Pembayaran</button>
                    </div>
                </form>
            </x-ui.sheet-modal>
        @endif

        {{-- Payment History --}}
        @if ($invoice->payments->isNotEmpty())
            <section class="surface-card rounded-[20px] overflow-hidden">
                <div class="px-5 py-4 sm:px-6 border-b border-line">
                    <h3 class="text-base font-bold text-ink">Riwayat Pembayaran &amp; Verifikasi</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-line text-ink-subtle uppercase tracking-wider text-[11px] font-semibold bg-surface-muted/40">
                                <th class="py-3 pl-6 pr-3">Tanggal Unggah</th>
                                <th class="py-3 px-3">Nominal</th>
                                <th class="py-3 px-3">Pengirim</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 pl-3 pr-6">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($invoice->payments as $pay)
                                @php
                                    $payTone = match ($pay->status->color()) {
                                        'success' => 'success',
                                        'danger' => 'danger',
                                        default => 'warning',
                                    };
                                @endphp
                                <tr>
                                    <td class="py-3.5 pl-6 pr-3 text-ink-muted tabular-nums">{{ $pay->paid_at->format('d/m/Y H:i') }}</td>
                                    <td class="py-3.5 px-3 font-bold text-ink tabular-nums">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                                    <td class="py-3.5 px-3 text-ink-muted">{{ $pay->sender_bank }} a.n. {{ $pay->sender_name }}</td>
                                    <td class="py-3.5 px-3"><x-ui.badge :tone="$payTone">{{ $pay->status->label() }}</x-ui.badge></td>
                                    <td class="py-3.5 pl-3 pr-6 text-ink-muted">{{ $pay->rejection_note ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @else
        {{-- Estimate View Before Official Invoice Is Issued --}}
        <section class="surface-card rounded-[20px] p-5 sm:p-7 space-y-6">
            <div class="border-b border-line pb-4">
                <x-ui.badge tone="warning" :dot="true">Menunggu Penerbitan Faktur Resmi</x-ui.badge>
                <h2 class="text-lg sm:text-xl font-extrabold text-ink mt-2">Estimasi Tagihan Pendaftaran</h2>
                <p class="text-xs sm:text-sm text-ink-muted mt-1">
                    Rincian biaya sementara berdasarkan kategori tim dan layanan yang telah disimpan.
                </p>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-line">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-line text-ink-subtle uppercase tracking-wider text-[11px] font-semibold bg-surface-muted/40">
                            <th class="py-3 pl-4 pr-3">Kategori / Layanan</th>
                            <th class="py-3 px-3 text-right">Biaya Satuan</th>
                            <th class="py-3 px-3 text-center">Jumlah</th>
                            <th class="py-3 pl-3 pr-4 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($pricing['items'] as $item)
                            <tr>
                                <td class="py-3.5 pl-4 pr-3 font-bold text-ink">{{ $item['category_name'] }}</td>
                                <td class="py-3.5 px-3 text-right text-ink-muted tabular-nums">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3 text-center text-ink-muted tabular-nums">{{ $item['count'] }} tim</td>
                                <td class="py-3.5 pl-3 pr-4 text-right font-bold text-ink tabular-nums">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-ink-muted">Belum ada tim yang didaftarkan.</td>
                            </tr>
                        @endforelse

                        @foreach ($registration->services as $regService)
                            @php
                                $srvUnitPrice = (int) ($regService->servicePackage?->unit_price ?? 0);
                                $srvSubtotal = $regService->quantity * $srvUnitPrice;
                            @endphp
                            <tr>
                                <td class="py-3.5 pl-4 pr-3 font-semibold text-ink">{{ $regService->servicePackage?->name ?? 'Paket Layanan' }}</td>
                                <td class="py-3.5 px-3 text-right text-ink-muted tabular-nums">Rp {{ number_format($srvUnitPrice, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3 text-center text-ink-muted tabular-nums">{{ $regService->quantity }}</td>
                                <td class="py-3.5 pl-3 pr-4 text-right font-bold text-ink tabular-nums">Rp {{ number_format($srvSubtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rounded-2xl border border-line bg-surface-muted/50 p-5 max-w-md ml-auto space-y-2 text-xs">
                <div class="flex justify-between text-ink-muted">
                    <span>Subtotal Biaya Tim</span>
                    <span class="font-semibold text-ink tabular-nums">Rp {{ number_format($pricing['subtotal'], 0, ',', '.') }}</span>
                </div>
                @if ($savedServicesTotal > 0)
                    <div class="flex justify-between text-ink-muted">
                        <span>Subtotal Paket Layanan</span>
                        <span class="font-semibold text-ink tabular-nums">Rp {{ number_format($savedServicesTotal, 0, ',', '.') }}</span>
                    </div>
                @endif
                @foreach ($pricing['discounts'] as $disc)
                    <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                        <span>Diskon ({{ $disc['name'] }})</span>
                        <span class="font-semibold tabular-nums">- Rp {{ number_format($disc['amount'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
                <div class="border-t border-line pt-2.5 flex justify-between text-sm font-extrabold text-ink">
                    <span>Estimasi Total</span>
                    <span class="text-accent tabular-nums">Rp {{ number_format($pricing['final_total'] + $savedServicesTotal, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-line no-print">
                <p class="text-xs text-ink-muted">Faktur tagihan resmi diterbitkan setelah konfirmasi kuota oleh panitia.</p>
                <button type="button" onclick="window.print()" class="btn-secondary text-xs px-4">
                    Cetak Estimasi
                </button>
            </div>
        </section>
    @endif
    @endif
</div>
