# Arsitektur & Struktur Website

## Layer
- `app/Models`, `app/Enums`, `app/Policies`
- `app/Actions/*` : logika bisnis (mis. `SubmitLoi`, `SubmitRoster`, `VerifyTeam`, `GenerateInvoice`, `AssignPot`)
- `app/Filament/*` : panel admin di path `/{ADMIN_PANEL_PATH}` (default `/admin-jambore`)
- `app/Livewire/Portal/*` : komponen portal pendaftar di path `/portal`
- `app/Http/Controllers/Public/*` : halaman publik
- `resources/views/{public,portal,pdf}`
- `tests/Feature`, `tests/Unit`

## Peta halaman
### Publik (`/`)
Beranda, info turnamen (fact sheet, linimasa), daftar peserta, kontak, halaman undangan via token (`/undangan/{token}`).

### Portal pendaftar (`/portal`)
1. Masuk / daftar / aktivasi akun dari undangan
2. Dashboard progres: LOI → Paket → Roster → Berkas → Bayar (stepper + tenggat)
3. LOI (form + unduh PDF untuk tanda tangan + unggah hasil tanda tangan)
4. Tim (pilih kategori) dan Roster (tabel editable, validasi langsung)
5. Berkas (unggah per pemain, status verifikasi, alasan penolakan)
6. Paket layanan (hotel, shuttle, meal box)
7. Invoice & pembayaran (unggah bukti)
8. Unduhan (surat undangan, roster PDF, kartu tim)
9. Profil & bantuan (kontak panitia)

### Panel admin (`/{ADMIN_PANEL_PATH}`, default `/admin-jambore`, Filament)
Dashboard statistik; Turnamen & kategori; Database sekolah; Undangan & log follow-up; Pendaftaran; Tim & verifikasi berkas (antrian review); Seeding & drawing; Paket & diskon; Invoice & pembayaran; Pengguna & peran; Ekspor (Excel/PDF); Log aktivitas; Pengaturan (Filament Settings: turnamen & mode pendaftaran, kategori & biaya, aturan diskon, aturan kelayakan, rekening bank, template surat/pesan, branding, retensi data), **Simulasi Tagihan**, Riwayat Perubahan Aturan.

## Otorisasi
- Pemisahan portal ketat berbasis tabel `roles` dan `model_has_roles`: panel admin (`/{ADMIN_PANEL_PATH}`) hanya dapat diakses `super_admin` dan `committee`, sedangkan portal pendaftar (`/portal`, `/login`, Google OAuth) khusus `registrant`. Tidak ada tautan panel admin pada halaman publik maupun portal pendaftar, serta redirect `url.intended` dipisahkan per portal.
- `super_admin`: semua. `committee`: kelola pendaftaran, verifikasi, undangan; tidak boleh ubah pengaturan sistem.
- `registrant`: hanya data `school_id` miliknya, hanya sebelum deadline atau selama status `draft/rejected`.

## Status & tenggat
Gunakan Enum + state transition eksplisit di Action (bukan ubah status sembarangan). Tenggat dibaca dari `tournaments`. Siapkan scheduled command untuk pengingat LOI/roster.

## Konfigurasi dinamis
Semua aturan bisnis dibaca dari database lewat service/Action (mis. `PricingService`, `EligibilityChecker`), bukan konstanta. `PricingService` menghitung total dari `categories`/`discount_rules` dan menulis snapshot ke `invoice_items`. `EligibilityChecker` membaca kolom kategori dan mengembalikan hasil `block`/`warn`. Template dirender dengan `TemplateRenderer` (placeholder daftar putih, tanpa Blade).

## Notifikasi
Email lewat queue. WhatsApp: awalnya tautan `wa.me` dengan template terisi (tanpa API). Integrasi API WhatsApp ditunda.

## Deploy (rencana)
VPS/hosting dengan PHP 8.3, MySQL 8, queue worker (Supervisor), scheduler (cron), storage privat, backup harian database.
HTTPS di belakang reverse proxy: set `APP_URL=https://domain` dan `SESSION_SECURE_COOKIE=true`, pastikan proxy mengirim `X-Forwarded-Proto`. Aplikasi mempercayai proxy (`trustProxies`) dan memaksa skema HTTPS di production (`URL::forceScheme`).
