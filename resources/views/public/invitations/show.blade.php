<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Undangan Resmi - {{ $school->name }} | {{ $tournament->name }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
    </style>
</head>
<body class="min-h-full flex flex-col text-slate-800 antialiased selection:bg-orange-500 selection:text-white">
    <!-- Header / Nav -->
    <header class="sticky top-0 z-30 backdrop-blur-md bg-white/80 border-b border-slate-200/80">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-orange-600 to-amber-500 flex items-center justify-center text-white font-bold shadow-md shadow-orange-500/20">
                    BK
                </div>
                <div>
                    <span class="text-xs font-semibold tracking-wider text-orange-600 uppercase">Jamboree Basket 2027</span>
                    <h1 class="text-sm font-bold text-slate-900 leading-none">Portal Undangan Resmi</h1>
                </div>
            </div>
            <div>
                <a href="{{ route('invitations.pdf', ['token' => $invitation->token]) }}" class="inline-flex items-center text-xs font-semibold px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 shadow-sm transition">
                    <svg class="w-4 h-4 mr-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    Unduh PDF
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 py-10 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto space-y-8">
            <!-- Hero Card: Apple Card style -->
            <div class="relative overflow-hidden rounded-3xl bg-white p-8 sm:p-12 shadow-sm border border-slate-200/80">
                <div class="absolute top-0 right-0 -mt-10 -mr-10 w-64 h-64 bg-gradient-to-bl from-orange-100 to-amber-50 rounded-full blur-2xl opacity-70 pointer-events-none"></div>

                <div class="relative z-10 space-y-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-800 border border-orange-200/60">
                            Undangan Kehormatan Jalur Prestasi
                        </span>
                        @if ($invitation->suggested_pot)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200/60">
                                Prioritas {{ $invitation->suggested_pot->label() }}
                            </span>
                        @endif
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                            No: {{ $invitation->letter_number ?: '001/BJKI-IND/XI/2026' }}
                        </span>
                    </div>

                    <div>
                        <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                            Selamat Datang, Kontingen
                        </h2>
                        <p class="text-2xl sm:text-3xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-orange-600 to-amber-600 mt-1">
                            {{ $school->name }}
                        </p>
                    </div>

                    <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl">
                        Berdasarkan rekam jejak prestasi kompetitif di tingkat regional dan Jawa Barat, Panitia Basketball Jamboree Kaina Indonesia 2027 menetapkan sekolah Anda sebagai <strong>Tim Unggulan (Seeded Team)</strong> untuk berpartisipasi di ajang basket pelajar terbesar awal tahun 2027.
                    </p>

                    @if ($school->achievement_notes)
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 text-sm">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Catatan Prestasi Terverifikasi Panitia</span>
                            <p class="font-medium text-slate-800">{{ $school->achievement_notes }}</p>
                        </div>
                    @endif

                    <!-- Deadline Banner -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between p-5 rounded-2xl bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-lg shadow-orange-500/15 gap-4">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-orange-100 block">Tenggat Konfirmasi Awal (LOI)</span>
                            <h3 class="text-xl font-black">
                                {{ $tournament->loi_deadline?->translatedFormat('l, d F Y') ?: 'Senin, 14 Desember 2026' }}
                            </h3>
                            <p class="text-xs text-orange-100 mt-0.5">Penguncian kuota kategori tim & pemilihan paket akomodasi kontingen luar daerah.</p>
                        </div>
                        <div class="shrink-0 flex items-center space-x-3">
                            <a href="{{ route('invitations.pdf', ['token' => $invitation->token]) }}" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white/20 hover:bg-white/30 text-white font-semibold text-sm backdrop-blur transition">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                Unduh Surat PDF
                            </a>
                            <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-white text-orange-700 font-bold text-sm shadow-md hover:bg-orange-50 transition">
                                Konfirmasi LOI
                                <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3 Grid Features: Apple Box Style -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Fasilitas 1 -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center font-bold">
                        1
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Hak Pot Unggulan (Seeded)</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Diposisikan pada Pot 1 / Pot 2 bagan pertandingan untuk menghindari pertemuan dini antartim satu wilayah di babak fase grup.
                    </p>
                </div>

                <!-- Fasilitas 2 -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center font-bold">
                        2
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Paket Bundling Kontingen</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Diskon pendaftaran multi-tim (15% tim ke-2 dst.), opsi hotel rekanan grup, shuttle stasiun/venue, dan meal box higienis harian.
                    </p>
                </div>

                <!-- Fasilitas 3 -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                        3
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Liaison Officer (LO) Khusus</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Setiap kontingen luar daerah didampingi LO panitia untuk memastikan koordinasi jadwal, transportasi lokal, dan kenyamanan atlet.
                    </p>
                </div>
            </div>

            <!-- Ringkasan Linimasa Turnamen -->
            <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm space-y-6">
                <h3 class="text-xl font-bold text-slate-900">Linimasa & Tahapan Kegiatan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-xs font-semibold text-orange-600">Batas LOI</span>
                        <h4 class="font-bold text-slate-900 mt-1">14 Des 2026</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Konfirmasi kuota & paket</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-xs font-semibold text-orange-600">Batas Roster</span>
                        <h4 class="font-bold text-slate-900 mt-1">10 Jan 2027</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Unggah berkas & pemain</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-xs font-semibold text-orange-600">Technical Meeting</span>
                        <h4 class="font-bold text-slate-900 mt-1">22/23 Jan 2027</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Drawing grup & keabsahan</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-xs font-semibold text-orange-600">Turnamen</span>
                        <h4 class="font-bold text-slate-900 mt-1">24–30 Jan 2027</h4>
                        <p class="text-xs text-slate-500 mt-0.5">GOR Darma Ayu Indramayu</p>
                    </div>
                </div>
            </div>

            <!-- Kontak Bantuan Panitia -->
            <div class="text-center py-6">
                <p class="text-sm text-slate-500">
                    Membutuhkan simulasi rombongan kontingen atau informasi akomodasi?
                </p>
                <div class="mt-2 flex items-center justify-center space-x-4">
                    <a href="https://wa.me/6281234567890" target="_blank" class="inline-flex items-center text-sm font-semibold text-orange-600 hover:text-orange-700">
                        Hubungi Koordinator via WhatsApp &rarr;
                    </a>
                </div>
            </div>
        </div>
    </main>

    <footer class="py-6 border-t border-slate-200/80 bg-white text-center text-xs text-slate-400">
        &copy; 2027 Basket Bersaudara Kaina Indonesia. Seluruh hak cipta dilindungi undang-undang.
    </footer>
</body>
</html>
