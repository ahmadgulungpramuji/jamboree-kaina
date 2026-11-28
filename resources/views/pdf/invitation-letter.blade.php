<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Undangan Resmi - {{ $school->name }}</title>
    <style>
        @page {
            margin: 2.5cm 2.5cm 2.5cm 2.5cm;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #111827;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #1f2937;
            padding-bottom: 12px;
            margin-bottom: 24px;
        }
        .header h1 {
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 0;
            text-transform: uppercase;
        }
        .header h2 {
            font-size: 13pt;
            font-weight: bold;
            color: #ea580c;
            margin: 4px 0 6px 0;
            text-transform: uppercase;
        }
        .header p {
            font-size: 8.5pt;
            color: #4b5563;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 18px;
            font-size: 10.5pt;
        }
        .meta-table td {
            vertical-align: top;
            padding: 2px 0;
        }
        .meta-label {
            width: 15%;
        }
        .meta-separator {
            width: 3%;
        }
        .recipient {
            margin-bottom: 20px;
        }
        .content {
            text-align: justify;
            white-space: pre-line;
            margin-bottom: 30px;
        }
        .event-box {
            background-color: #f9fafb;
            border-left: 4px solid #ea580c;
            padding: 10px 14px;
            margin: 15px 0;
            font-size: 10pt;
        }
        .event-box table td {
            padding: 3px 0;
        }
        .signature-table {
            width: 100%;
            margin-top: 40px;
            page-break-inside: avoid;
        }
        .signature-col {
            width: 50%;
        }
        .signature-right {
            text-align: right;
        }
        .signature-space {
            height: 70px;
        }
        .signer-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Basket Bersaudara Kaina Indonesia</h1>
        <h2>Basketball Jamboree Kaina Indonesia 2027</h2>
        <p>Sekretariat: GOR Darma Ayu, Kabupaten Indramayu, Jawa Barat | Email: panitia@jamboreekaina.id | WA: 0812-3456-7890</p>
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
            <td>1 (Satu) Berkas Fact Sheet & Formulir LOI</td>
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
        <strong>Detail Pelaksanaan Kegiatan:</strong>
        <table style="width: 100%; margin-top: 6px;">
            <tr>
                <td style="width: 28%;">Nama Kejuaraan</td>
                <td style="width: 4%;">:</td>
                <td><strong>{{ $tournament->name }}</strong></td>
            </tr>
            <tr>
                <td>Tanggal Turnamen</td>
                <td>:</td>
                <td>{{ $tournament->starts_on->translatedFormat('d') }} – {{ $tournament->ends_on->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td>Tempat Pelaksanaan</td>
                <td>:</td>
                <td>{{ $tournament->venue }}</td>
            </tr>
            <tr>
                <td>Kategori Jenjang</td>
                <td>:</td>
                <td>SD / Sederajat, SMP / Sederajat, SMA / Sederajat (Putra & Putri)</td>
            </tr>
            <tr>
                <td>Batas Akhir LOI</td>
                <td>:</td>
                <td><strong>{{ $tournament->loi_deadline?->translatedFormat('d F Y') ?: '14 Desember 2026' }}</strong></td>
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
                Panitia Pelaksana Basketball Jamboree 2027<br>
                <div class="signature-space"></div>
                <span class="signer-name">{{ $signerName }}</span><br>
                <span>{{ $signerTitle }}</span>
            </td>
        </tr>
    </table>
</body>
</html>
