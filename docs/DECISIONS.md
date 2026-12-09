# Keputusan & Pertanyaan Terbuka (Diperbarui)

Prinsip utama hasil diskusi: **aturan bisnis ditentukan dan diubah admin lewat panel**, bukan di-hardcode. Pengembangan tidak boleh menunggu angka final; angka diisi admin belakangan.

Pembagian:
- Memengaruhi uang/validasi → kolom/tabel bertipe + audit log.
- Kosmetik/umum → tabel `settings` (key → JSON).
- Alur status (draft → verified dst.) → tetap di kode (Enum + transisi eksplisit), TIDAK dinamis.

| ID | Topik | Status | Implementasi |
|---|---|---|---|
| D-01 | Mode pendaftaran | CONFIGURABLE | `tournaments.registration_mode` (`open`/`invite_only`/`hybrid`) + `registration_opens_at`/`closes_at`. Default: `hybrid`. |
| D-02 | Diskon multi-tim | CONFIGURABLE | Tabel `discount_rules` (min_teams, applies_to, type, value, priority, valid_from/until, stackable). Perbedaan PDF (15–20% vs 10–15%) diputuskan admin. |
| D-03 | Biaya registrasi | CONFIGURABLE | `categories.fee`; opsional `category_prices` (early bird/jalur) pasca-MVP. Nominal diisi admin, bukan developer. |
| D-04 | Aturan kelayakan | CONFIGURABLE | Kolom eksplisit per kategori (rentang lahir, min/maks pemain, maks tim per sekolah, `allow_loan_players`) + keketatan `block`/`warn`. Tanpa rule engine generik. |
| D-05 | Pembayaran | CONFIGURABLE | Tabel `payment_accounts`. MVP transfer manual + unggah bukti. Gateway ditunda. |
| D-06 | Retensi data pemain | CONFIGURABLE | `settings.retention_days` dibaca scheduled command penghapus berkas. Usulan awal 30 hari. |
| D-07 | Warna aksen & logo | CONFIGURABLE | `settings` → CSS variables. Wajib validasi kontras. |
| D-08 | Waiting list | CONFIGURABLE | `categories.quota`, `waitlist_enabled`, opsi promosi otomatis/manual. Default: aktif, manual. |
| D-09 | Template surat | CONFIGURABLE | `document_templates` dengan placeholder dari daftar putih (mis. `{{nama_sekolah}}`), diganti lewat string replace. **Dilarang** Blade/kode dari input admin. Kop & tanda tangan = unggahan gambar. |
| D-10 | Perubahan harga/diskon vs invoice lama | DISARANKAN | Hanya berlaku invoice baru (snapshot di `invoice_items`). Tombol "terbitkan ulang" per sekolah untuk kasus khusus, hanya super_admin, tercatat di audit log. Menunggu konfirmasi pengguna. |
| D-11 | Perubahan aturan usia setelah roster terisi | DISARANKAN | Tidak validasi ulang otomatis; tim terdampak diberi tanda untuk ditinjau panitia. |
| D-12 | Autentikasi Google OAuth (Pendaftar) | DISETUJUI | Registrasi & login via Google (Socialite) khusus role `registrant`. Akun baru tanpa password lokal, akun `registrant` lama otomatis di-link jika email cocok; akun `super_admin`/`committee` ditolak dan tidak di-link. Panduan kredensial di `docs/GOOGLE_OAUTH_SETUP.md`. |
| D-13 | Pemisahan Portal Pendaftar & Panel Admin | DISETUJUI | Portal pendaftar (`/`, `/login`, `/portal`) memakai guard `web` dan panel admin (`/{ADMIN_PANEL_PATH}`, default `/admin-jambore`, configurable via `.env`) memakai guard `admin` (`User::$guard_name = 'web'` untuk Spatie Permission). Keduanya dipisahkan total tanpa tautan/tombol admin di UI publik maupun pendaftar. Alur panel admin menggunakan tiga tahap: Welcome (`/{ADMIN_PANEL_PATH}`) → Login (`/{ADMIN_PANEL_PATH}/login`) → Dashboard (`/{ADMIN_PANEL_PATH}/dashboard`), dan logout mengarah kembali ke Welcome admin. Akses langsung ke `/portal` maupun `/{ADMIN_PANEL_PATH}/dashboard` (serta resource/ekspor admin) tanpa autentikasi dan otorisasi yang sesuai ditolak dengan `403 Access Denied` (`EnsureRegistrant`, `AuthenticateAdmin`, dan `resources/views/errors/403.blade.php`). Validasi berbasis tabel `roles`/`model_has_roles` diterapkan di `EnsureRegistrant`, `AuthenticateAdmin`, `WelcomeController`, `User::canAccessPanel()`, `Fortify::authenticateUsing()`, dan `GoogleAuthController`, disertai `AdminLoginResponse`, `AdminLogoutResponse`, dan `PortalLoginResponse` untuk mencegah cross-redirect `url.intended`. |
| D-14 | Foto profil pemain di Tahap 2 | DISETUJUI | Setiap pemain dapat melampirkan foto profil (JPG/PNG maks. 2 MB) yang disimpan sebagai dokumen `photo` pada disk privat. Foto **opsional** saat pemain diinput dan hanya boleh diubah selama tim berstatus `DRAFT`; satu pemain maksimal satu foto aktif (unggah ulang mengganti). Saat **mengunci roster** (`SubmitRoster`), seluruh pemain wajib sudah memiliki foto atau penguncian ditolak dengan pesan yang menyebut pemain yang belum lengkap. Foto tidak memerlukan verifikasi panitia, tidak ditampilkan di PDF roster, disembunyikan dari Tahap 3 (`DocumentType::uploadableCases()` mengecualikan `PHOTO`, case enum tetap dipertahankan), dan dikecualikan dari daftar/`docs_done` Tahap 3 (`Dashboard::collectAllDocuments()`). Pratinjau foto memakai route ber-Policy `documents.preview` (inline, `Cache-Control: private, no-store`). Edit data oleh admin, pembuatan ID card, dan pembukaan kembali tim ditolak adalah pekerjaan lanjutan di luar keputusan ini. |
| D-15 | Registri logo brand dinamis | DISETUJUI | Logo turnamen dikelola sebagai entitas `brand_logos` (disk `public`, folder `branding/`) lewat resource Filament **Branding & Logo** khusus `super_admin`: tambah/ubah/hapus/nonaktifkan/urutkan, serta tepat satu logo utama. `BrandLogoSeeder` mendaftarkan logo Kaina (utama) dan PERBASI dari aset `database/seeders/assets/branding/` secara idempoten (`php artisan db:seed --class=BrandLogoSeeder`); file sumber hasil konversi hanya aset seed — path yang tampil di UI selalu berasal dari database. Favicon & ikon aplikasi digenerate ulang otomatis dari logo utama (`GenerateBrandFavicons`). Upload dibatasi PNG/JPEG agar aman untuk PDF (dompdf). |
| D-16 | Pencarian sekolah di form Undangan Jalur Prestasi | DISETUJUI | Sama seperti pencarian LOI di portal pendaftar: sumber data API Kemendikbud (`PublicSchoolRegionService::searchSchools`, minimal 3 huruf atau NPSN 8 digit, filter jenjang SD/SMP/SMA) digabung dengan tabel `schools` lokal dan di-dedupe berdasarkan NPSN/nama. Hasil API yang belum ada di lokal memakai token `npsn:{npsn}` dan dibuatkan record `School` otomatis (`ResolveInvitationSchool`) saat undangan disimpan; `school_id` tetap kolom FK yang dipakai. Bila sekolah+turnamen sudah memiliki undangan, admin diarahkan ke undangan yang ada (redirect + notifikasi), bukan membuat duplikat. |

## Pengaman wajib untuk fitur dinamis
1. Snapshot nominal/diskon pada invoice saat terbit.
2. Audit log setiap perubahan aturan (siapa, kapan, nilai lama, nilai baru).
3. Hanya `super_admin` yang boleh mengubah uang & aturan; `committee` read-only.
4. Halaman **Simulasi Tagihan** di admin ("3 tim SMP = berapa?") sebelum aturan dipublikasikan.
5. Aturan punya masa berlaku & status draft/aktif, bukan langsung berlaku.

## Masih perlu input pengguna (tidak memblokir pengembangan)
- Warna aksen & logo resmi, kop surat, rekening panitia, nominal biaya, keputusan D-10 dan D-11.
