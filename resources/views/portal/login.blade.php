<x-layouts.app :use-livewire="false" title="Masuk — Portal Pendaftar">
<div class="min-h-dvh flex flex-col lg:grid lg:grid-cols-12">
    {{-- Left Editorial Panel (Desktop Only) --}}
    <aside class="hidden lg:flex lg:col-span-5 xl:col-span-5 flex-col justify-between border-r border-line bg-surface p-10 xl:p-12">
        <div class="flex items-center justify-between">
            <a href="{{ route('home') }}" class="pressable inline-flex items-center rounded-xl">
                <x-ui.brand-mark size="lg" />
            </a>
        </div>

        <div class="space-y-6 max-w-md">
            <x-ui.badge tone="accent" :dot="true">24–30 Januari 2027 &middot; GOR Darma Ayu</x-ui.badge>
            <h2 class="display-heading text-3xl xl:text-4xl font-extrabold text-ink">
                Kelola keikutsertaan sekolah Anda dalam satu portal.
            </h2>
            <p class="text-sm text-ink-muted leading-relaxed">
                Masuk untuk mengisi konfirmasi LOI, menyusun roster pemain dan ofisial, mengunggah berkas keabsahan privat, serta memantau faktur pendaftaran.
            </p>

            <ul class="space-y-3 pt-2 text-sm text-ink-muted">
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-accent-soft text-accent text-xs font-bold tabular-nums">1</span>
                    <span>Pemilihan kategori tim &amp; paket akomodasi kontingen.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-accent-soft text-accent text-xs font-bold tabular-nums">2</span>
                    <span>Penyusunan daftar 12 pemain &amp; 3 ofisial per tim.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-accent-soft text-accent text-xs font-bold tabular-nums">3</span>
                    <span>Penyimpanan berkas identitas siswa di disk privat terenkripsi.</span>
                </li>
            </ul>
        </div>

        <div class="space-y-4">
            <x-ui.brand-logos size="md" />
            <p class="text-xs text-ink-subtle">
                &copy; {{ date('Y') }} Basketball Jamboree Kaina Indonesia.
            </p>
        </div>
    </aside>

    {{-- Right Auth Form --}}
    <main class="flex-1 lg:col-span-7 flex flex-col justify-between p-4 sm:p-8 lg:p-12 pt-[calc(1rem+env(safe-area-inset-top,0px))] pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))]">
        {{-- Top Micro Bar --}}
        <div class="flex items-center justify-between max-w-md w-full mx-auto">
            <a href="{{ route('home') }}" class="btn-ghost px-2.5 text-xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Beranda
            </a>
            <x-ui.theme-toggle />
        </div>

        {{-- Centered Form Container --}}
        <div class="w-full max-w-md mx-auto my-auto py-8">
            <div class="lg:hidden mb-6">
                <x-ui.brand-mark size="md" />
            </div>

            <div class="mb-6">
                <h1 class="section-heading text-2xl sm:text-3xl font-extrabold text-ink">Masuk ke Portal Pendaftar</h1>
                <p class="text-sm text-ink-muted mt-1">Gunakan akun perwakilan sekolah atau masuk cepat dengan Google.</p>
            </div>

            <div class="surface-card rounded-[20px] p-6 sm:p-7 space-y-5">
                @if ($errors->any())
                    <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3.5 text-xs text-rose-700 dark:text-rose-300" role="alert">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <a href="{{ route('auth.google.redirect') }}" class="btn-secondary w-full text-sm">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z" fill="#4285F4"/>
                        <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                        <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                        <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                    </svg>
                    Masuk dengan Google
                </a>

                <div class="relative">
                    <div class="absolute inset-0 flex items-center" aria-hidden="true">
                        <div class="w-full border-t border-line"></div>
                    </div>
                    <div class="relative flex justify-center text-xs">
                        <span class="bg-surface px-3 text-ink-subtle font-medium">atau masuk dengan email</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-semibold text-ink mb-1.5">Alamat Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            autocapitalize="none"
                            autocorrect="off"
                            placeholder="pelatih@sekolah.sch.id"
                            class="input-field"
                        />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-semibold text-ink">Kata Sandi</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-xs font-medium text-ink-muted hover:text-ink">Lupa sandi?</a>
                            @endif
                        </div>
                        <div class="relative">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="input-field pr-11"
                            />
                            <button
                                type="button"
                                data-password-toggle="password"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                aria-pressed="false"
                                class="pressable absolute right-1.5 top-1/2 -translate-y-1/2 inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-subtle hover:text-ink"
                            >
                                <svg data-eye-open class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg data-eye-closed class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none min-h-[36px]">
                        <input id="remember" type="checkbox" name="remember" class="h-4 w-4 rounded border-line-strong accent-accent" />
                        <span class="text-xs font-medium text-ink-muted">Ingat sesi saya di perangkat ini</span>
                    </label>

                    <button type="submit" class="btn-primary w-full text-sm">
                        Masuk ke Portal
                    </button>
                </form>

                <div class="pt-4 border-t border-line text-center">
                    <p class="text-xs text-ink-muted">
                        Belum memiliki akun sekolah?
                        <a href="{{ route('register') }}" class="font-semibold text-accent hover:underline">Daftar sekarang</a>
                    </p>
                </div>
            </div>
        </div>

        <div class="max-w-md w-full mx-auto text-center lg:hidden text-xs text-ink-subtle">
            &copy; {{ date('Y') }} Basketball Jamboree Kaina Indonesia.
        </div>
    </main>
</div>
</x-layouts.app>
