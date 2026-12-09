@php
    $school = $registration->school;
    $tournament = $registration->tournament;

    $selectedCounts = [];
    $levelTeamSum = ['sd' => 0, 'smp' => 0, 'sma' => 0];
    $levelHasTeamEst = ['sd' => false, 'smp' => false, 'sma' => false];

    foreach ($registration->teams as $team) {
        $lvlKey = $team->category->level->value;
        $key = $lvlKey . '_' . $team->category->gender->value;
        $selectedCounts[$key] = ($selectedCounts[$key] ?? 0) + 1;

        if ($team->estimated_players !== null) {
            $levelTeamSum[$lvlKey] += (int) $team->estimated_players;
            $levelHasTeamEst[$lvlKey] = true;
        }
    }

    $savedServices = $registration->services->keyBy('service_package_id');
    $hasAnyService = $registration->services->isNotEmpty();

    $estSd = $levelHasTeamEst['sd'] ? $levelTeamSum['sd'] : $registration->estimated_players_sd;
    $estSmp = $levelHasTeamEst['smp'] ? $levelTeamSum['smp'] : $registration->estimated_players_smp;
    $estSma = $levelHasTeamEst['sma'] ? $levelTeamSum['sma'] : $registration->estimated_players_sma;

    $levels = [
        ['key' => 'sd', 'label' => 'SD / Sederajat', 'est' => $estSd],
        ['key' => 'smp', 'label' => 'SMP / Sederajat', 'est' => $estSmp],
        ['key' => 'sma', 'label' => 'SMA / Sederajat', 'est' => $estSma],
    ];

    $totalTeams = $registration->teams->count();
    $totalDelegation = $registration->total_delegation
        ?? ((int) ($estSd ?? 0) + (int) ($estSmp ?? 0) + (int) ($estSma ?? 0));

    $submittedDate = ($registration->loi_submitted_at ?? now())->translatedFormat('d F Y');
    $cityLabel = ($school->city && $school->city !== '-') ? $school->city : '......................';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Formulir Konfirmasi Keikutsertaan (LOI 6.1) — {{ $school->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 18mm 18mm 18mm;
        }
        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            color: #1f2937;
            font-size: 9pt;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .doc-running-header {
            text-align: right;
            font-size: 7.5pt;
            color: #6b7280;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .doc-title-bar {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 6px;
            margin-bottom: 14px;
        }
        .doc-part {
            color: #d97706;
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .doc-main-title {
            color: #1e3a8a;
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .sub-title {
            font-size: 10pt;
            font-weight: bold;
            color: #111827;
            margin: 0 0 10px 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .info-table td {
            border: 1px solid #d1d5db;
            padding: 5px 8px;
            vertical-align: top;
            font-size: 8.8pt;
        }
        .info-label {
            width: 34%;
            font-weight: bold;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .info-colon {
            width: 3%;
            text-align: center;
            border-right: none !important;
        }
        .info-value {
            width: 63%;
            border-left: none !important;
            color: #111827;
        }
        .section-heading {
            font-size: 9pt;
            font-weight: bold;
            color: #111827;
            margin: 12px 0 6px 0;
        }
        .cat-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .cat-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            border: 1px solid #1e3a8a;
            padding: 6px 8px;
            font-size: 8.5pt;
            text-align: left;
        }
        .cat-table th.center,
        .cat-table td.center {
            text-align: center;
        }
        .cat-table td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            font-size: 8.8pt;
        }
        .cat-table tr.total-row td {
            background-color: #f8fafc;
            font-weight: bold;
            color: #111827;
        }
        .service-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 14px 4px;
        }
        .service-table td {
            padding: 2px 0;
            vertical-align: top;
            font-size: 8.8pt;
            line-height: 1.4;
        }
        .service-check {
            width: 30px;
            white-space: nowrap;
            font-family: 'DejaVu Sans', sans-serif;
            font-weight: bold;
            color: #111827;
        }
        .service-label {
            color: #1f2937;
        }
        .chk-inline {
            font-family: 'DejaVu Sans', sans-serif;
            white-space: nowrap;
        }
        .statement {
            font-size: 8.8pt;
            text-align: justify;
            margin: 10px 0 18px 0;
            color: #1f2937;
        }
        .signature-wrap {
            width: 100%;
            margin-top: 8px;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }
        .signature-box {
            width: 44%;
            vertical-align: top;
            font-size: 8.8pt;
        }
        .signature-space {
            height: 58px;
        }
        .signature-line {
            border-bottom: 1px dotted #4b5563;
            padding-bottom: 2px;
            margin-bottom: 3px;
        }
        .doc-footer {
            position: fixed;
            bottom: -6mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 7.5pt;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    @include('pdf.partials.brand-header')

    <div class="doc-running-header">
        {{ strtoupper($tournament->name) }} &nbsp;|&nbsp; BERKAS UNDANGAN &amp; REKRUTMEN TIM
    </div>

    <div class="doc-title-bar">
        <span class="doc-part">BAGIAN 6 |</span>
        <span class="doc-main-title">FORMULIR KONFIRMASI KEIKUTSERTAAN &amp; REKAPITULASI ROSTER</span>
    </div>

    <h1 class="sub-title">6.1 Formulir Konfirmasi Keikutsertaan (Letter of Intent)</h1>

    <table class="info-table">
        <tr>
            <td class="info-label">Nama Sekolah / Yayasan</td>
            <td class="info-colon">:</td>
            <td class="info-value">{{ $school->name }}</td>
        </tr>
        @if($school->npsn)
            <tr>
                <td class="info-label">NPSN</td>
                <td class="info-colon">:</td>
                <td class="info-value">{{ $school->npsn }}</td>
            </tr>
        @endif
        <tr>
            <td class="info-label">Alamat Lengkap Sekolah</td>
            <td class="info-colon">:</td>
            <td class="info-value">{{ $school->address ?: '-' }}</td>
        </tr>
        @php
            $regionParts = array_filter([
                $school->village ? 'Kel./Desa ' . $school->village : null,
                $school->district ? 'Kec. ' . $school->district : null,
                ($school->city && $school->city !== '-') ? $school->city : null,
                $school->province ?: null,
            ]);
            $regionText = implode(', ', $regionParts);
            if ($regionText !== '' && $school->postal_code) {
                $regionText .= ' ' . $school->postal_code;
            }
        @endphp
        <tr>
            <td class="info-label">Wilayah Administratif</td>
            <td class="info-colon">:</td>
            <td class="info-value">{{ $regionText !== '' ? $regionText : '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">Nama Kepala Sekolah</td>
            <td class="info-colon">:</td>
            <td class="info-value">{{ $registration->principal_name ?: '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">Nama Manajer / PIC Tim</td>
            <td class="info-colon">:</td>
            <td class="info-value">{{ $registration->manager_name ?: '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">Nomor WhatsApp &amp; Email Aktif</td>
            <td class="info-colon">:</td>
            <td class="info-value">{{ trim(($registration->manager_phone ?: '-') . ' / ' . ($registration->manager_email ?: '-')) }}</td>
        </tr>
    </table>

    <div class="section-heading">Kategori Tim yang Diikuti (Beri tanda centang &check; pada kolom yang sesuai):</div>

    <table class="cat-table">
        <thead>
            <tr>
                <th style="width: 28%;">Jenjang Pendidikan</th>
                <th class="center" style="width: 22%;">Kategori Putra</th>
                <th class="center" style="width: 22%;">Kategori Putri</th>
                <th class="center" style="width: 28%;">Perkiraan Jumlah Pemain</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($levels as $lvl)
                @php
                    $putraCount = $selectedCounts[$lvl['key'] . '_putra'] ?? 0;
                    $putriCount = $selectedCounts[$lvl['key'] . '_putri'] ?? 0;
                    $hasPutra = $putraCount > 0;
                    $hasPutri = $putriCount > 0;
                    $estCount = $lvl['est'];
                @endphp
                <tr>
                    <td><strong>{{ $lvl['label'] }}</strong></td>
                    <td class="center" style="white-space: nowrap;"><span class="chk-inline">[&nbsp;{!! $hasPutra ? '&#10003;' : '&nbsp;' !!}&nbsp;]</span> Ya{{ $putraCount > 1 ? ' (' . $putraCount . ' Tim)' : '' }}</td>
                    <td class="center" style="white-space: nowrap;"><span class="chk-inline">[&nbsp;{!! $hasPutri ? '&#10003;' : '&nbsp;' !!}&nbsp;]</span> Ya{{ $putriCount > 1 ? ' (' . $putriCount . ' Tim)' : '' }}</td>
                    <td class="center">{{ $estCount !== null ? $estCount : '..........' }} Atlet</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td>TOTAL KESELURUHAN</td>
                <td class="center">Total Tim: {{ $totalTeams > 0 ? $totalTeams : '.......' }} Tim</td>
                <td class="center">Total Rombongan:</td>
                <td class="center">{{ $totalDelegation > 0 ? $totalDelegation : '..........' }} Orang</td>
            </tr>
        </tbody>
    </table>

    <div class="section-heading">Pilihan Layanan Kontingen Luar Daerah (Beri tanda centang &check;):</div>
    <table class="service-table">
        <tr>
            <td class="service-check">[&nbsp;{!! ! $hasAnyService ? '&#10003;' : '&nbsp;' !!}&nbsp;]</td>
            <td class="service-label">Hanya Registrasi Pertandingan (Akomodasi &amp; transportasi diatur mandiri oleh sekolah)</td>
        </tr>
        @foreach ($servicePackages as $package)
            @php
                $selectedPkg = $savedServices->get($package->id);
                $isPkgSelected = $selectedPkg && $selectedPkg->quantity > 0;
                $serviceLabel = match ($package->type) {
                    \App\Enums\ServiceType::HOTEL => 'Paket Bundling Akomodasi Hotel Rekanan (Perkiraan kebutuhan: ' . ($isPkgSelected ? $selectedPkg->quantity : '..........') . ' Kamar)',
                    \App\Enums\ServiceType::SHUTTLE => 'Koordinasi Transportasi Lokal / Shuttle (Titik tiba: Stasiun Jatibarang / Stasiun Cirebon / Bus Rombongan)',
                    \App\Enums\ServiceType::MEAL => 'Paket Konsumsi (Meal Box) Harian selama hari pertandingan',
                    default => $package->name,
                };
            @endphp
            <tr>
                <td class="service-check">[&nbsp;{!! $isPkgSelected ? '&#10003;' : '&nbsp;' !!}&nbsp;]</td>
                <td class="service-label">{{ $serviceLabel }}</td>
            </tr>
        @endforeach
    </table>

    <p class="statement">
        Dengan ini kami menyatakan bahwa sekolah kami bersedia berpartisipasi pada {{ $tournament->name }}
        dan akan melengkapi berkas pendaftaran serta daftar susunan pemain (roster) sesuai tenggat waktu yang ditetapkan panitia.
    </p>

    <div class="signature-wrap">
        <table class="signature-table">
            <tr>
                <td style="width: 56%;"></td>
                <td class="signature-box">
                    <div>{{ $cityLabel }}, {{ $submittedDate }}</div>
                    <div>Mengetahui,</div>
                    <div><strong>Kepala Sekolah / Wakasek Kesiswaan</strong></div>
                    <div class="signature-space"></div>
                    <div style="font-size: 7.8pt; color: #6b7280; margin-bottom: 4px;">(Tanda tangan &amp; stempel sekolah)</div>
                    <div class="signature-line">Nama: {{ $registration->principal_name ?: '........................................' }}</div>
                    <div>NIP/NIK: {{ $registration->principal_nip ?: '.....................................' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="doc-footer">
        Basket Bersaudara Kaina Indonesia &bull; GOR Darma Ayu, Kabupaten Indramayu &bull; 24&ndash;30 Januari 2027
    </div>
</body>
</html>
