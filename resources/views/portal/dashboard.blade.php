<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Pendaftar — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full text-slate-800 antialiased font-sans">
    <div class="min-h-full flex flex-col justify-between">
        <header class="border-b border-slate-200/80 bg-white/80 backdrop-blur sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <a href="{{ route('home') }}" class="flex items-center space-x-3">
                        <div class="h-9 w-9 rounded-xl bg-orange-600 flex items-center justify-center text-white font-bold text-lg shadow-sm">
                            K
                        </div>
                        <div>
                            <span class="font-semibold tracking-tight text-slate-900 block leading-tight">Portal Pendaftar</span>
                            <span class="text-xs text-slate-500 font-medium">Jamboree Kaina 2027</span>
                        </div>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-slate-600 hidden sm:inline">{{ auth()->user()?->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-slate-600 hover:text-rose-600 px-3 py-1.5 rounded-lg border border-slate-200 hover:border-rose-200 transition">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 w-full">
            <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mb-2">Selamat datang di Portal Pendaftar</h1>
                <p class="text-slate-600 text-sm max-w-2xl leading-relaxed">
                    Sistem pendaftaran turnamen basket resmi. Alur pendaftaran meliputi Letter of Intent (LOI), pemilihan paket layanan, pengisian roster tim, verifikasi berkas pemain, serta pembayaran.
                </p>

                <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="p-5 rounded-xl border border-slate-100 bg-slate-50/60">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tahap 1</span>
                        <h3 class="font-semibold text-slate-900 mt-1">Konfirmasi LOI</h3>
                        <p class="text-xs text-slate-500 mt-1">Tenggat: 14 Desember 2026</p>
                    </div>
                    <div class="p-5 rounded-xl border border-slate-100 bg-slate-50/60">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tahap 2</span>
                        <h3 class="font-semibold text-slate-900 mt-1">Roster & Berkas</h3>
                        <p class="text-xs text-slate-500 mt-1">Tenggat: 10 Januari 2027</p>
                    </div>
                    <div class="p-5 rounded-xl border border-slate-100 bg-slate-50/60">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tahap 3</span>
                        <h3 class="font-semibold text-slate-900 mt-1">Pelaksanaan</h3>
                        <p class="text-xs text-slate-500 mt-1">24–30 Januari 2027</p>
                    </div>
                </div>
            </div>
        </main>

        <footer class="border-t border-slate-200 bg-white py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-xs text-slate-500">
                &copy; 2027 Panitia Pelaksana Basketball Jamboree Kaina Indonesia.
            </div>
        </footer>
    </div>
    @livewireScripts
</body>
</html>
