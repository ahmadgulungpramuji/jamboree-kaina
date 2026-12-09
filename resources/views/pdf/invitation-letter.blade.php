@php
    $theme = $branding ?? \App\Support\BrandingTheme::current();
    $accent = $theme['accent'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Undangan Resmi - {{ $school->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 20mm 22mm 22mm 22mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.55;
            color: #111113;
            margin: 0;
            padding: 0;
        }
        .accent-bar {
            height: 4px;
            background-color: {{ $accent }};
            margin-bottom: 14px;
        }
        .header {
            border-bottom: 1.5px solid #111113;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 13.5pt;
            font-weight: bold;
            letter-spacing: 0.3px;
            margin: 0;
            text-transform: uppercase;
            color: #111113;
        }
        .header h2 {
            font-size: 11pt;
            font-weight: bold;
            color: {{ $accent }};
            margin: 3px 0 5px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .header p {
            font-size: 8.5pt;
            color: #5e5e68;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 9.5pt;
        }
        .meta-table td {
            vertical-align: top;
            padding: 2px 0;
        }
        .meta-label {
            width: 15%;
            color: #5e5e68;
        }
        .meta-separator {
            width: 3%;
            color: #5e5e68;
        }
        .recipient {
            margin-bottom: 18px;
        }
        .content {
            text-align: justify;
            white-space: pre-line;
            margin-bottom: 22px;
        }
        .event-box {
            background-color: #f7f7f5;
            border: 1px solid #e4e4e7;
            border-left: 3.5px solid {{ $accent }};
            padding: 12px 15px;
            margin: 16px 0 20px 0;
            font-size: 9.5pt;
        }
        .event-box table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .event-box table td {
            padding: 2.5px 0;
            vertical-align: top;
        }
        .signature-table {
            width: 100%;
            margin-top: 32px;
            page-break-inside: avoid;
        }
        .signature-col {
            width: 50%;
        }
        .signature-right {
            text-align: right;
        }
        .signature-space {
            height: 62px;
        }
        .signer-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="accent-bar"></div>

    @include('pdf.partials.brand-header')

    <div class="header">
        <h1>Basket Bersaudara Kaina Indonesia</h1>
        <h2>Basketball Jamboree Kaina Indonesia 2027</h2>
        <p>
            Sekretariat: {{ $tournament->venue ?: 'GOR Darma Ayu, Kabupaten Indramayu' }} &bull;
            Email: {{ $theme['committee_email'] }} &bull;
            WA: {{ $theme['committee_phone'] }}
        </p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nomor</td>
            <td class="meta-separator">:</td>
            <td><strong>{{ $invitation->letter_number ?: '001/BJKI-IND/XI/2026' }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Lampiran</td>
            <td class="meta-separator">:</td>
            <td>1 (Satu) Berkas Fact Sheet &amp; Formulir LOI</td>
        </tr>
        <tr>
            <td class="meta-label">Perihal</td>
            <td class="meta-separator">:</td>
            <td><strong>Undangan Kehormatan Jalur Prestasi (Seeded Team)</strong></td>
        </tr>
    </table>

    <div class="recipient">
        Kepada Yth.<br>
        <strong>Kepala Sekolah {{ $school->name }}</strong><br>
        di {{ $school->city }}
    </div>

    <div class="content">{{ $renderedBody }}</div>

    <div class="event-box">
        <strong style="font-size: 8.5pt; text-transform: uppercase; letter-spacing: 0.5px; color: #52525b;">Detail Pelaksanaan Kegiatan</strong>
        <table>
            <tr>
                <td style="width: 28%; color: #5e5e68;">Nama Kejuaraan</td>
                <td style="width: 3%;">:</td>
                <td><strong>{{ $tournament->name }}</strong></td>
            </tr>
            <tr>
                <td style="color: #5e5e68;">Tanggal Turnamen</td>
                <td>:</td>
                <td>{{ $tournament->starts_on->translatedFormat('d') }}–{{ $tournament->ends_on->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td style="color: #5e5e68;">Tempat Pelaksanaan</td>
                <td>:</td>
                <td>{{ $tournament->venue }}</td>
            </tr>
            <tr>
                <td style="color: #5e5e68;">Kategori Jenjang</td>
                <td>:</td>
                <td>SD / Sederajat, SMP / Sederajat, SMA / Sederajat (Putra &amp; Putri)</td>
            </tr>
            <tr>
                <td style="color: #5e5e68;">Batas Akhir LOI</td>
                <td>:</td>
                <td><strong style="color: {{ $accent }};">{{ $tournament->loi_deadline?->translatedFormat('d F Y') ?: '14 Desember 2026' }}</strong></td>
            </tr>
        </table>
    </div>

    <p style="text-align: justify;">
        Demikian surat undangan ini kami sampaikan. Atas perhatian, dukungan, dan partisipasi {{ $school->name }}, kami ucapkan terima kasih.
    </p>

    <table class="signature-table">
        <tr>
            <td class="signature-col"></td>
            <td class="signature-col signature-right">
                Indramayu, {{ now()->translatedFormat('d F Y') }}<br>
                Panitia Pelaksana {{ $tournament->name }}<br>
                <div class="signature-space"></div>
                <span class="signer-name">{{ $signerName }}</span><br>
                <span style="color: #5e5e68;">{{ $signerTitle }}</span>
            </td>
        </tr>
    </table>
</body>
</html>
