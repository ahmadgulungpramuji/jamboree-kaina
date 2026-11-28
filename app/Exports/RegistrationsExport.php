<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\Invoice;
use App\Models\Registration;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RegistrationsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        protected int $tournamentId
    ) {}

    /**
     * @return Collection<int, Registration>
     */
    public function collection(): Collection
    {
        return Registration::query()
            ->withoutGlobalScopes()
            ->where('tournament_id', $this->tournamentId)
            ->with(['school', 'teams.category', 'teams.players', 'services.servicePackage', 'latestInvoice'])
            ->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'ID Pendaftaran',
            'Nama Sekolah',
            'Kota / Wilayah',
            'Jalur Masuk',
            'Status Pendaftaran',
            'Jumlah Tim',
            'Kategori Tim',
            'Total Pemain',
            'Nama Manajer',
            'Kontak Manajer',
            'Nomor Invoice',
            'Status Pembayaran',
            'Total Tagihan (Rp)',
            'Jumlah Dibayar (Rp)',
        ];
    }

    /**
     * @param  Registration  $registration
     * @return list<string|int>
     */
    public function map($registration): array
    {
        $categories = $registration->teams->map(fn ($t) => $t->category->level->label().' '.$t->category->gender->label())->implode(', ');
        $totalPlayers = $registration->teams->sum(fn ($t) => $t->players->count());
        $invoice = $registration->latestInvoice;

        $invoiceNumber = '-';
        $invoiceStatus = 'Belum Terbit';
        $finalAmount = 0;
        $paidAmount = 0;

        if ($invoice instanceof Invoice) {
            $invoiceNumber = $invoice->invoice_number;
            $invoiceStatus = $invoice->status->label();
            $finalAmount = $invoice->final_amount;
            $paidAmount = $invoice->paid_amount;
        }

        return [
            $registration->id,
            $registration->school->name,
            $registration->school->city ?? '-',
            $registration->entry_path->label(),
            $registration->status->label(),
            $registration->teams->count(),
            $categories ?: '-',
            $totalPlayers,
            $registration->manager_name ?? '-',
            $registration->manager_phone ?? '-',
            $invoiceNumber,
            $invoiceStatus,
            $finalAmount,
            $paidAmount,
        ];
    }
}
