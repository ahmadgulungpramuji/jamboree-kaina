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
| D-12 | Autentikasi Google OAuth (Pendaftar) | DISETUJUI | Registrasi & login via Google (Socialite) untuk pendaftar sekolah. Akun baru tanpa password lokal, akun lama otomatis di-link jika email cocok. Admin tetap lewat panel Filament. Panduan kredensial di `docs/GOOGLE_OAUTH_SETUP.md`. |

## Pengaman wajib untuk fitur dinamis
1. Snapshot nominal/diskon pada invoice saat terbit.
2. Audit log setiap perubahan aturan (siapa, kapan, nilai lama, nilai baru).
3. Hanya `super_admin` yang boleh mengubah uang & aturan; `committee` read-only.
4. Halaman **Simulasi Tagihan** di admin ("3 tim SMP = berapa?") sebelum aturan dipublikasikan.
5. Aturan punya masa berlaku & status draft/aktif, bukan langsung berlaku.

## Masih perlu input pengguna (tidak memblokir pengembangan)
- Warna aksen & logo resmi, kop surat, rekening panitia, nominal biaya, keputusan D-10 dan D-11.
