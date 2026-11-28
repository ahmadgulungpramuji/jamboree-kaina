<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page {
            size: A4;
            margin: 20mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 11pt;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .header table {
            width: 100%;
        }
        .title {
            font-size: 18pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
            text-transform: uppercase;
        }
        .subtitle {
            font-size: 10pt;
            color: #ea580c;
            font-weight: bold;
            margin-top: 3px;
        }
        .inv-badge {
            text-align: right;
        }
        .inv-number {
            font-size: 16pt;
            font-weight: bold;
            color: #ea580c;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            font-size: 9pt;
            font-weight: bold;
            border-radius: 4px;
            text-transform: uppercase;
            margin-top: 5px;
        }
        .status-unpaid { background: #fef3c7; color: #b45309; }
        .status-paid { background: #dcfce7; color: #15803d; border: 1px solid #16a34a; }
        .meta-table {
            width: 100%;
            margin-bottom: 25px;
        }
        .meta-table td {
            vertical-align: top;
            width: 50%;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .items-table th {
            background: #f8fafc;
            border-bottom: 2px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
            font-size: 9pt;
            text-transform: uppercase;
            color: #475569;
        }
        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10pt;
        }
        .total-box {
            width: 100%;
        }
        .total-box td {
            padding: 5px 10px;
        }
        .grand-total {
            font-size: 13pt;
            font-weight: bold;
            color: #ea580c;
            border-top: 2px solid #0f172a;
        }
        .bank-info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px 15px;
            border-radius: 6px;
            margin-top: 25px;
            font-size: 10pt;
        }
        .footer {
            margin-top: 40px;
            font-size: 8pt;
            color: #94a3b8;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="title">BASKETBALL JAMBOREE</div>
                    <div class="subtitle">KAINA INDONESIA 2027 &bull; INDRAMAYU</div>
                    <div style="font-size: 9pt; color: #64748b; margin-top: 4px;">
                        GOR Darma Ayu, Kabupaten Indramayu &bull; 24–30 Januari 2027
                    </div>
                </td>
                <td class="inv-badge">
                    <div style="font-size: 9pt; color: #64748b; text-transform: uppercase;">Tagihan Pendaftaran</div>
                    <div class="inv-number">{{ $invoice->invoice_number }}</div>
                    <div class="status-badge {{ $invoice->status === App\Enums\InvoiceStatus::PAID ? 'status-paid' : 'status-unpaid' }}">
                        {{ $invoice->status->label() }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td>
                <strong style="color: #64748b; font-size: 8pt; text-transform: uppercase;">Ditagihkan Kepada:</strong><br>
                <strong style="font-size: 12pt; color: #0f172a;">{{ $invoice->registration->school->name }}</strong><br>
                Kota/Kab: {{ $invoice->registration->school->city ?? '-' }}<br>
                Penanggung Jawab: {{ $invoice->registration->manager_name ?? '-' }}<br>
                Kontak: {{ $invoice->registration->manager_phone ?? '-' }}
            </td>
            <td style="text-align: right;">
                <strong style="color: #64748b; font-size: 8pt; text-transform: uppercase;">Detail Faktur:</strong><br>
                Tanggal Terbit: <strong>{{ $invoice->issued_at->format('d/m/Y') }}</strong><br>
                Batas Pembayaran: <strong>{{ $invoice->due_at ? $invoice->due_at->format('d/m/Y') : '-' }}</strong><br>
                Jalur: <strong>{{ $invoice->registration->entry_path->label() }}</strong>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 55%;">Deskripsi Rincian</th>
                <th style="width: 15%; text-align: right;">Harga Satuan</th>
                <th style="width: 10%; text-align: center;">Jumlah</th>
                <th style="width: 15%; text-align: right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->description }}</strong>
                    </td>
                    <td style="text-align: right;">
                        @if ($item->unit_price < 0)
                            - Rp {{ number_format(abs($item->unit_price), 0, ',', '.') }}
                        @else
                            Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                        @endif
                    </td>
                    <td style="text-align: center;">{{ $item->quantity }}</td>
                    <td style="text-align: right; font-weight: bold;">
                        @if ($item->subtotal < 0)
                            <span style="color: #16a34a;">- Rp {{ number_format(abs($item->subtotal), 0, ',', '.') }}</span>
                        @else
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="width: 100%;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                @if ($invoice->paymentAccount)
                    <div class="bank-info">
                        <strong>INSTRUKSI PEMBAYARAN TRANSFER:</strong><br>
                        Bank: <strong>{{ $invoice->paymentAccount->bank_name }}</strong><br>
                        Nomor Rekening: <strong style="font-size: 12pt; color: #ea580c;">{{ $invoice->paymentAccount->account_number }}</strong><br>
                        Atas Nama: <strong>{{ $invoice->paymentAccount->account_holder }}</strong><br>
                        <span style="font-size: 8pt; color: #64748b; margin-top: 4px; display: block;">
                            * Harap sertakan nomor invoice pada berita transfer dan unggah bukti transfer di portal pendaftar.
                        </span>
                    </div>
                @endif
            </td>
            <td style="width: 50%; vertical-align: top;">
                <table class="total-box" style="width: 100%;">
                    <tr>
                        <td style="text-align: right; color: #64748b;">Subtotal:</td>
                        <td style="text-align: right; font-weight: bold; width: 140px;">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if ($invoice->discount_total > 0)
                        <tr>
                            <td style="text-align: right; color: #16a34a;">Potongan Diskon:</td>
                            <td style="text-align: right; font-weight: bold; color: #16a34a;">- Rp {{ number_format($invoice->discount_total, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    <tr class="grand-total">
                        <td style="text-align: right;">Total Tagihan:</td>
                        <td style="text-align: right;">Rp {{ number_format($invoice->final_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="text-align: right; color: #64748b;">Jumlah Dibayar:</td>
                        <td style="text-align: right; font-weight: bold; color: #15803d;">Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="text-align: right; color: #64748b;">Sisa Tagihan:</td>
                        <td style="text-align: right; font-weight: bold; color: {{ max(0, $invoice->final_amount - $invoice->paid_amount) > 0 ? '#b45309' : '#15803d' }};">
                            Rp {{ number_format(max(0, $invoice->final_amount - $invoice->paid_amount), 0, ',', '.') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        Faktur elektronik sah diterbitkan oleh Panitia Pelaksana Basketball Jamboree Kaina Indonesia 2027. Dicetak otomatis oleh sistem.
    </div>
</body>
</html>
