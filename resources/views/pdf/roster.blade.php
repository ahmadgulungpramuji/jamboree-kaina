@php
    $theme = $branding ?? \App\Support\BrandingTheme::current();
    $accent = $theme['accent'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Pengesahan Roster — {{ $team->registration->school->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 15mm 16mm 15mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            color: #111113;
            font-size: 9pt;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .accent-bar {
            height: 4px;
            background-color: {{ $accent }};
            margin-bottom: 12px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1px solid #d4d4d8;
            margin-bottom: 14px;
        }
        .doc-title {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: -0.2px;
            margin: 0;
        }
        .doc-sub {
            font-size: 8.5pt;
            font-weight: bold;
            color: {{ $accent }};
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }
        .status-box {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 4px;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            background-color: #f4f4f5;
            border: 1px solid #d4d4d8;
            color: #111113;
        }
        .meta-box {
            background-color: #f7f7f5;
            border: 1px solid #e4e4e7;
            border-left: 3px solid {{ $accent }};
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .meta-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .section-title {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #52525b;
            margin: 12px 0 6px 0;
        }
        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .table-data th {
            background-color: #f4f4f5;
            border-top: 1px solid #d4d4d8;
            border-bottom: 1px solid #d4d4d8;
            padding: 6px 7px;
            font-size: 7.5pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #52525b;
            text-align: left;
        }
        .table-data td {
            border-bottom: 1px solid #e4e4e7;
            padding: 6px 7px;
            font-size: 8.5pt;
        }
        .jersey-chip {
            display: inline-block;
            min-width: 24px;
            text-align: center;
            font-weight: bold;
            background-color: #f4f4f5;
            border: 1px solid #d4d4d8;
            border-radius: 3px;
            padding: 1px 4px;
        }
        .sign-table {
            width: 100%;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
        }
        .sign-line {
            margin: 48px auto 4px auto;
            width: 68%;
            border-top: 1px solid #71717a;
            padding-top: 4px;
            font-weight: bold;
        }
        .footer {
            margin-top: 18px;
            font-size: 7.5pt;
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
            <td style="padding-bottom: 10px;">
                <div class="doc-title">LEMBAR PENGESAHAN ROSTER TIM</div>
                <div class="doc-sub">Basketball Jamboree Kaina Indonesia 2027 &bull; GOR Darma Ayu</div>
            </td>
            <td style="text-align: right; vertical-align: top; padding-bottom: 10px;">
                <div style="font-size: 7.5pt; color: #71717a; text-transform: uppercase; margin-bottom: 3px;">Status Roster</div>
                <span class="status-box">{{ $team->status->label() }}</span>
            </td>
        </tr>
    </table>

    <div class="meta-box">
        <table>
            <tr>
                <td style="width: 55%; vertical-align: top;">
                    <span style="font-size: 7.5pt; color: #71717a; text-transform: uppercase;">Asal Sekolah</span><br>
                    <strong style="font-size: 10.5pt;">{{ $team->registration->school->name }}</strong><br>
                    <span style="color: #52525b;">Wilayah: {{ $team->registration->school->city ?? 'Jawa Barat' }}</span>
                </td>
                <td style="width: 45%; text-align: right; vertical-align: top;">
                    <span style="font-size: 7.5pt; color: #71717a; text-transform: uppercase;">Kategori Tanding</span><br>
                    <strong style="font-size: 10.5pt; color: {{ $accent }};">{{ $team->category->level->label() }} {{ $team->category->gender->label() }}</strong><br>
                    <span style="color: #52525b;">Kostum: {{ $team->home_color ?? 'Terang' }} / {{ $team->away_color ?? 'Gelap' }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">Daftar Pemain Terdaftar ({{ $team->players->count() }} / {{ $team->category->max_players }})</div>
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 9%; text-align: center;">Jersey</th>
                <th style="width: 33%;">Nama Lengkap Pemain</th>
                <th style="width: 15%;">NISN</th>
                <th style="width: 22%;">Tempat &amp; Tanggal Lahir</th>
                <th style="width: 9%;">Kelas</th>
                <th style="width: 7%; text-align: center;">Pinjam</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($team->players as $idx => $player)
                <tr>
                    <td style="text-align: center; color: #71717a;">{{ $idx + 1 }}</td>
                    <td style="text-align: center;"><span class="jersey-chip">#{{ $player->jersey_number }}</span></td>
                    <td><strong>{{ $player->full_name }}</strong></td>
                    <td style="font-family: monospace;">{{ $player->nisn }}</td>
                    <td>{{ $player->birth_place }}, {{ $player->birth_date->format('d/m/Y') }}</td>
                    <td>{{ $player->grade }}</td>
                    <td style="text-align: center;">{{ $player->is_loan_player ? 'Ya' : '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #71717a; padding: 14px;">Belum ada pemain terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Daftar Ofisial Tim ({{ $team->officials->count() }} / {{ $team->category->max_officials }})</div>
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 24%;">Peran / Jabatan</th>
                <th style="width: 38%;">Nama Lengkap</th>
                <th style="width: 18%;">Nomor Telepon</th>
                <th style="width: 15%;">Lisensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($team->officials as $idx => $off)
                <tr>
                    <td style="text-align: center; color: #71717a;">{{ $idx + 1 }}</td>
                    <td><strong>{{ $off->role->label() }}</strong></td>
                    <td>{{ $off->full_name }}</td>
                    <td>{{ $off->phone }}</td>
                    <td>{{ $off->license ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #71717a; padding: 12px;">Belum ada ofisial terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                Mengetahui &amp; Menyetujui,<br>
                <span style="color: #52525b;">Manajer / Pelatih Kepala</span>
                <div class="sign-line">{{ $team->registration->manager_name ?? 'Manajer Tim' }}</div>
            </td>
            <td>
                Diverifikasi Oleh,<br>
                <span style="color: #52525b;">Technical Delegate Turnamen</span>
                <div class="sign-line">{{ $team->verifier->name ?? 'Panitia Pelaksana' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dicetak dari sistem Basketball Jamboree Kaina Indonesia 2027 &bull; {{ $theme['committee_email'] }}
    </div>
</body>
</html>
