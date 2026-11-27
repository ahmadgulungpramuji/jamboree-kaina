# Prompt Instalasi Laravel + Livewire (untuk Antigravity)

Pakai setelah Langkah 1–3 di `PROMPT_AWAL.md` selesai dan repo GitHub baru sudah ada. Salin isi di bawah garis.

---

Sekarang kerjakan Fase 0 (instalasi) proyek ini. Patuhi `AGENTS.md`. Rencana dulu, tunggu persetujuan saya, baru eksekusi. Folder proyek ini sudah berisi dokumen; jangan menimpa `AGENTS.md`, `docs/`, atau `PROMPT_*.md`.

1. CEK LINGKUNGAN
Periksa versi PHP (butuh ≥ 8.3 dan ekstensi umum Laravel: mbstring, intl, pdo_mysql, gd, zip, fileinfo, bcmath), Composer, Node + npm, MySQL 8 (atau MariaDB setara), dan Git. Beri tahu OS yang terdeteksi. Jika ada yang kurang, beri saya langkah instalasi untuk OS tersebut dan berhenti menunggu saya. Jangan menginstal software sistem tanpa izin.

2. VERSI TERBARU
Cek dokumentasi resmi untuk versi stabil terbaru Laravel, Livewire, Filament, Tailwind, Pest, dan paket di bawah, serta kompatibilitasnya satu sama lain. Laporkan tabel versi yang akan dipakai sebelum memasang.

3. BUAT PROYEK LARAVEL
Karena folder sudah berisi file, buat proyek di folder sementara lalu pindahkan isinya ke root proyek (atau gunakan cara resmi yang aman untuk folder tidak kosong). Tanpa starter kit berbayar. Untuk autentikasi portal pendaftar, bandingkan opsi (starter kit Livewire resmi bila gratis dan bebas konflik dengan Filament, atau Fortify + komponen Livewire sendiri), rekomendasikan satu, dan tunggu persetujuan saya.

4. PAKET WAJIB
- Livewire (versi stabil terbaru; bila Filament sudah membawanya, jangan duplikasi)
- Filament (panel admin di `/admin`)
- Tailwind CSS + Vite (bawaan Laravel)
- spatie/laravel-permission, spatie/laravel-activitylog
- barryvdh/laravel-dompdf, maatwebsite/excel
- Dev: Pest (+ plugin Laravel & Livewire), Laravel Pint, Larastan, laravel/pail (opsional)
Jangan memasang paket lain tanpa meminta izin.

5. KONFIGURASI
- Database MySQL `jamboree_kaina` (utf8mb4). Isi `.env` lokal; pastikan `.env` ada di `.gitignore`; buat `.env.example` tanpa rahasia. Minta saya mengisi kredensial DB, jangan mengarang password.
- `APP_NAME="Basketball Jamboree Kaina Indonesia"`, `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, faker locale `id_ID`.
- Instal paket bahasa Indonesia untuk pesan validasi (`lang/id`).
- Disk filesystem privat untuk berkas pemain (`private`), `storage:link` hanya untuk aset publik.
- Queue `database`, session/cache `database` atau `file` untuk dev.
- `Model::preventLazyLoading()` dan `Model::shouldBeStrict()` di non-production.
- Pint (preset Laravel), Larastan level 6, Pest dengan satu test contoh yang lolos.

6. KERANGKA AWAL
- Buat panel Filament di path `/admin` dan satu user super admin **dummy lokal** lewat seeder (email dan password dibaca dari `.env`, bukan ditulis di kode).
- Buat route `/` (halaman publik placeholder) dan `/portal` (dilindungi auth, placeholder Livewire).
- Siapkan seeder role: `super_admin`, `committee`, `registrant`.
- Siapkan struktur folder sesuai `docs/ARCHITECTURE.md` (Actions, Enums, Policies, Livewire/Portal, views).
- Belum membuat migrasi domain (tournaments dst.); itu Fase 1.

7. GIT & CI
Branch `main` + branch kerja `chore/bootstrap`. Commit kecil dengan Conventional Commits. Tambahkan GitHub Actions: `pint --test`, `phpstan`, `pest` pada push/PR. Buka PR ke `main`, jangan push paksa.

8. VERIFIKASI
Jalankan dan tampilkan hasilnya: `php artisan about`, `php artisan migrate:fresh --seed`, `vendor/bin/pint --test`, `vendor/bin/phpstan`, `vendor/bin/pest`, `npm run build`. Pastikan `/admin` bisa login dan `/portal` mengarahkan ke login. Ringkas apa yang dibuat dan apa yang perlu saya lakukan manual.

Mulai dari langkah 1 dan 2, lalu berikan rencana dan tunggu persetujuan saya.
