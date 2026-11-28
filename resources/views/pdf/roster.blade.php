<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Formulir Roster Resmi - {{ $team->school->name ?? $team->registration->school->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            color: #0f172a;
            font-size: 10pt;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header table { width: 100%; }
        .title {
            font-size: 15pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .subtitle {
            font-size: 9pt;
            color: #ea580c;
            font-weight: bold;
        }
        .meta-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 10px 12px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .meta-box table { width: 100%; font-size: 9.5pt; }
        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .table-data th {
            background: #e2e8f0;
            border: 1px solid #94a3b8;
            padding: 6px 8px;
            font-size: 8.5pt;
            text-transform: uppercase;
            text-align: left;
        }
        .table-data td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            font-size: 9pt;
        }
        .sign-table {
            width: 100%;
            margin-top: 25px;
            font-size: 9pt;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .sign-space {
            height: 55px;
        }
        .badge-verified {
            color: #15803d;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="title">LEMBAR PENGESAHAN ROSTER TIM</div>
                    <div class="subtitle">BASKETBALL JAMBOREE KAINA INDONESIA 2027 &bull; INDRAMAYU</div>
                </td>
                <td style="text-align: right;">
                    <div style="font-size: 8.5pt; color: #64748b;">Status Roster:</div>
                    <div style="font-size: 11pt; font-weight: bold;" class="badge-verified">
                        {{ $team->status->label() }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="meta-box">
        <table>
            <tr>
                <td style="width: 50%;">
                    Asal Sekolah: <strong>{{ $team->registration->school->name }}</strong><br>
                    Kota / Wilayah: <strong>{{ $team->registration->school->city ?? 'Jawa Barat' }}</strong>
                </td>
                <td style="width: 50%; text-align: right;">
                    Kategori Tanding: <strong style="color: #ea580c; font-size: 11pt;">{{ $team->category->level->label() }} {{ $team->category->gender->label() }}</strong><br>
                    Warna Kostum: Home ({{ $team->home_color ?? 'Terang' }}) / Away ({{ $team->away_color ?? 'Gelap' }})
                </td>
            </tr>
        </table>
    </div>

    <h4 style="margin: 0 0 6px 0; text-transform: uppercase; font-size: 9pt;">Daftar Pemain Terdaftar (Maks. 12 Orang)</h4>
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 8%; text-align: center;">Jersey</th>
                <th style="width: 35%;">Nama Lengkap Pemain</th>
                <th style="width: 15%;">NISN</th>
                <th style="width: 22%;">Tempat & Tanggal Lahir</th>
                <th style="width: 10%;">Kelas</th>
                <th style="width: 5%; text-align: center;">Pinjam</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($team->players as $idx => $player)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td style="text-align: center; font-weight: bold;">#{{ $player->jersey_number }}</td>
                    <td><strong>{{ $player->full_name }}</strong></td>
                    <td style="font-family: monospace;">{{ $player->nisn }}</td>
                    <td>{{ $player->birth_place }}, {{ $player->birth_date->format('d/m/Y') }}</td>
                    <td>{{ $player->grade }}</td>
                    <td style="text-align: center;">{{ $player->is_loan_player ? 'Ya' : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #94a3b8;">Belum ada pemain terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h4 style="margin: 12px 0 6px 0; text-transform: uppercase; font-size: 9pt;">Daftar Ofisial Tim (Maks. 3 Orang)</h4>
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 25%;">Peran / Jabatan</th>
                <th style="width: 40%;">Nama Lengkap</th>
                <th style="width: 15%;">Nomor Telepon</th>
                <th style="width: 15%;">Lisensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($team->officials as $idx => $off)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td><strong>{{ $off->role->label() }}</strong></td>
                    <td>{{ $off->full_name }}</td>
                    <td>{{ $off->phone }}</td>
                    <td>{{ $off->license ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #94a3b8;">Belum ada ofisial terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                Mengetahui & Menyetujui,<br>
                <strong>Manajer / Pelatih Kepala</strong>
                <div class="sign-space"></div>
                ( <strong>{{ $team->registration->manager_name ?? '....................................' }}</strong> )
            </td>
            <td>
                Diverifikasi Oleh Panitia,<br>
                <strong>Technical Delegate (TD) Turnamen</strong>
                <div class="sign-space"></div>
                ( <strong>{{ $team->verifier->name ?? 'Panitia Pelaksana' }}</strong> )
            </td>
        </tr>
    </table>
</body>
</html>
