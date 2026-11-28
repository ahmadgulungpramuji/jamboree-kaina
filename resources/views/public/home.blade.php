<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full text-slate-800 antialiased font-sans">
    <div class="min-h-full flex flex-col justify-between">
        <header class="border-b border-slate-200/80 bg-white/80 backdrop-blur sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="h-9 w-9 rounded-xl bg-orange-600 flex items-center justify-center text-white font-bold text-lg shadow-sm">
                        K
                    </div>
                    <div>
                        <span class="font-semibold tracking-tight text-slate-900 block leading-tight">Basketball Jamboree</span>
                        <span class="text-xs text-slate-500 font-medium">Kaina Indonesia 2027</span>
                    </div>
                </div>
                <div class="flex items-center space-x-3">
                    @auth
                        <a href="{{ route('portal.dashboard') }}" class="text-sm font-medium text-slate-700 hover:text-slate-900 px-3 py-1.5 rounded-lg transition">Portal Pendaftar</a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-medium text-slate-700 hover:text-slate-900 px-3 py-1.5 rounded-lg transition">Masuk Portal</a>
                        <a href="/admin" class="text-xs font-medium text-slate-500 hover:text-slate-700 px-2.5 py-1 rounded-md border border-slate-200 transition">Panel Admin</a>
                    @endauth
                </div>
            </div>
        </header>

        <main class="flex-1 flex items-center justify-center px-4 py-16 sm:px-6 lg:px-8">
            <div class="max-w-2xl text-center">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-orange-50 px-3 py-1 text-xs font-medium text-orange-700 ring-1 ring-inset ring-orange-600/20 mb-6">
                    24–30 Januari 2027 • GOR Darma Ayu, Indramayu
                </span>
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-slate-900 mb-4">
                    Basketball Jamboree <br class="hidden sm:inline" />Kaina Indonesia 2027
                </h1>
                <p class="text-base sm:text-lg text-slate-600 mb-8 max-w-xl mx-auto leading-relaxed">
                    Turnamen bola basket antar sekolah (SD, SMP, SMA putra & putri). Portal resmi pendaftaran tim, verifikasi berkas, dan layanan peserta.
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a href="{{ route('portal.dashboard') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-slate-900 text-white font-medium text-sm hover:bg-slate-800 shadow-sm transition">
                        Buka Portal Pendaftar &rarr;
                    </a>
                    <a href="/admin" class="w-full sm:w-auto inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-white border border-slate-200 text-slate-700 font-medium text-sm hover:bg-slate-50 transition">
                        Masuk Panitia (/admin)
                    </a>
                </div>
            </div>
        </main>

        <footer class="border-t border-slate-200 bg-white py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-xs text-slate-500">
                &copy; 2027 Panitia Pelaksana Basketball Jamboree Kaina Indonesia. Seluruh hak cipta dilindungi.
            </div>
        </footer>
    </div>
</body>
</html>
