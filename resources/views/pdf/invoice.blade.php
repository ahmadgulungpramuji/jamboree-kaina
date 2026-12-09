@php
    $theme = $branding ?? \App\Support\BrandingTheme::current();
    $accent = $theme['accent'];
    $remaining = max(0, $invoice->final_amount - $invoice->paid_amount);
    $isPaid = $invoice->status === App\Enums\InvoiceStatus::PAID;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 18mm 20mm 18mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            color: #111113;
            font-size: 9.5pt;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .accent-bar {
            height: 4px;
            background-color: {{ $accent }};
            margin-bottom: 18px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1px solid #d4d4d8;
            padding-bottom: 14px;
            margin-bottom: 20px;
        }
        .brand-title {
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: -0.3px;
            color: #111113;
            margin: 0;
        }
        .brand-sub {
            font-size: 9pt;
            font-weight: bold;
            color: {{ $accent }};
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-top: 2px;
        }
        .brand-meta {
            font-size: 8.5pt;
            color: #5e5e68;
            margin-top: 4px;
        }
        .inv-right {
            text-align: right;
            vertical-align: top;
        }
        .inv-label {
            font-size: 8pt;
            color: #71717a;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .inv-number {
            font-size: 14pt;
            font-weight: bold;
            color: #111113;
            margin-top: 2px;
        }
        .status-pill {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 9px;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-radius: 4px;
        }
        .status-paid {
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .status-unpaid {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
        }
        .meta-card {
            background-color: #f7f7f5;
            border: 1px solid #e4e4e7;
            padding: 12px 14px;
            vertical-align: top;
        }
        .meta-kicker {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #71717a;
            margin-bottom: 5px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
        }
        .items-table th {
            background-color: #f4f4f5;
            border-top: 1px solid #d4d4d8;
            border-bottom: 1px solid #d4d4d8;
            padding: 8px 10px;
            text-align: left;
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #52525b;
        }
        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e4e4e7;
            font-size: 9.5pt;
        }
        .summary-wrap {
            width: 100%;
            border-collapse: collapse;
        }
        .bank-box {
            background-color: #f7f7f5;
            border: 1px solid #e4e4e7;
            border-left: 3px solid {{ $accent }};
            padding: 12px 14px;
            font-size: 9pt;
        }
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 4px 8px;
            font-size: 9.5pt;
        }
        .totals-final td {
            border-top: 2px solid #111113;
            padding-top: 8px;
            padding-bottom: 6px;
            font-size: 11.5pt;
            font-weight: bold;
        }
        .footer {
            margin-top: 32px;
            padding-top: 10px;
            border-top: 1px solid #e4e4e7;
            font-size: 8pt;
            color: #71717a;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="accent-bar"></div>

    @include('pdf.partials.brand-header')

    <table class="header-table">
        <tr>
            <td style="vertical-align: top; padding-bottom: 12px;">
                <div class="brand-title">BASKETBALL JAMBOREE</div>
                <div class="brand-sub">Kaina Indonesia 2027 &bull; Indramayu</div>
                <div class="brand-meta">
                    GOR Darma Ayu, Kab. Indramayu &bull; 24–30 Januari 2027
                </div>
            </td>
            <td class="inv-right" style="padding-bottom: 12px;">
                <div class="inv-label">Faktur Tagihan Resmi</div>
                <div class="inv-number">{{ $invoice->invoice_number }}</div>
                <div class="status-pill {{ $isPaid ? 'status-paid' : 'status-unpaid' }}">
                    {{ $invoice->status->label() }}
                </div>
            </td>
        </tr>
    </table>

    <table class="meta-grid">
        <tr>
            <td class="meta-card" style="width: 52%;">
                <div class="meta-kicker">Ditagihkan Kepada</div>
                <div style="font-size: 11pt; font-weight: bold; color: #111113; margin-bottom: 3px;">
                    {{ $invoice->registration->school->name }}
                </div>
                <div style="color: #52525b;">
                    Kota/Kab: {{ $invoice->registration->school->city ?? '—' }}<br>
                    Penanggung Jawab: {{ $invoice->registration->manager_name ?? '—' }}<br>
                    Kontak: {{ $invoice->registration->manager_phone ?? '—' }}
                </div>
            </td>
            <td style="width: 3%;"></td>
            <td class="meta-card" style="width: 45%; text-align: right;">
                <div class="meta-kicker">Detail Dokumen</div>
                <div style="color: #52525b;">
                    Tanggal Terbit: <strong style="color: #111113;">{{ $invoice->issued_at->translatedFormat('d M Y') }}</strong><br>
                    Batas Pembayaran: <strong style="color: #111113;">{{ $invoice->due_at ? $invoice->due_at->translatedFormat('d M Y') : '—' }}</strong><br>
                    Jalur Pendaftaran: <strong style="color: #111113;">{{ $invoice->registration->entry_path->label() }}</strong>
                </div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%; text-align: center;">No</th>
                <th style="width: 50%;">Deskripsi Item</th>
                <th style="width: 18%; text-align: right;">Harga Satuan</th>
                <th style="width: 8%; text-align: center;">Jml</th>
                <th style="width: 18%; text-align: right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $idx => $item)
                <tr>
                    <td style="text-align: center; color: #71717a;">{{ $idx + 1 }}</td>
                    <td><strong>{{ $item->description }}</strong></td>
                    <td style="text-align: right; color: #52525b;">
                        @if ($item->unit_price < 0)
                            - Rp {{ number_format(abs($item->unit_price), 0, ',', '.') }}
                        @else
                            Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                        @endif
                    </td>
                    <td style="text-align: center;">{{ $item->quantity }}</td>
                    <td style="text-align: right; font-weight: bold;">
                        @if ($item->subtotal < 0)
                            <span style="color: #047857;">- Rp {{ number_format(abs($item->subtotal), 0, ',', '.') }}</span>
                        @else
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-wrap">
        <tr>
            <td style="width: 52%; vertical-align: top;">
                @if ($invoice->paymentAccount)
                    <div class="bank-box">
                        <div class="meta-kicker">Instruksi Transfer Resmi</div>
                        Bank: <strong>{{ $invoice->paymentAccount->bank_name }}</strong><br>
                        No. Rekening: <strong style="font-size: 11pt; color: {{ $accent }};">{{ $invoice->paymentAccount->account_number }}</strong><br>
                        Atas Nama: <strong>{{ $invoice->paymentAccount->account_holder }}</strong>
                        <div style="font-size: 7.5pt; color: #71717a; margin-top: 6px;">
                            Cantumkan nomor faktur pada berita transfer dan unggah bukti bayar di Portal Pendaftar.
                        </div>
                    </div>
                @endif
            </td>
            <td style="width: 4%;"></td>
            <td style="width: 44%; vertical-align: top;">
                <table class="totals-table">
                    <tr>
                        <td style="color: #52525b;">Subtotal</td>
                        <td style="text-align: right; font-weight: bold;">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if ($invoice->discount_total > 0)
                        <tr>
                            <td style="color: #047857;">Potongan Diskon</td>
                            <td style="text-align: right; font-weight: bold; color: #047857;">- Rp {{ number_format($invoice->discount_total, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    <tr class="totals-final">
                        <td>Total Tagihan</td>
                        <td style="text-align: right; color: {{ $accent }};">Rp {{ number_format($invoice->final_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="color: #52525b;">Telah Diverifikasi</td>
                        <td style="text-align: right; font-weight: bold; color: #047857;">Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="color: #52525b;">Sisa Tagihan</td>
                        <td style="text-align: right; font-weight: bold; color: {{ $remaining > 0 ? '#b45309' : '#047857' }};">
                            Rp {{ number_format($remaining, 0, ',', '.') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        Faktur elektronik resmi Basketball Jamboree Kaina Indonesia 2027 &bull; Email: {{ $theme['committee_email'] }} &bull; WA: {{ $theme['committee_phone'] }}
    </div>
</body>
</html>
