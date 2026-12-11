# Roadmap

Centang `[x]` saat selesai. Jangan loncat fase.

## Fase 0 — Persiapan
- [x] Baca semua dokumen di `docs/` dan PDF sumber; ringkas pemahaman, ajukan pertanyaan.
- [x] Buat repo GitHub **baru** (private) + `git init`, `.gitignore`, branch `main`.
- [x] Audit skill eksternal (lihat `SKILLS.md`), tunggu persetujuan.
- [x] Scaffold Laravel + MySQL, Pest, Pint, Larastan, locale `id`, timezone Jakarta.
- [x] CI sederhana (GitHub Actions: pint, pest, phpstan). (Workflow dihapus sesuai preferensi pengguna).

## Fase 1 — Fondasi
- [x] Auth, role & permission, Filament terpasang.
- [x] Migrasi + model + enum + factory + seeder (tournaments, categories, schools dari PDF Bagian 1).
- [x] Policy & global scope per sekolah.
- [x] Tabel konfigurasi dinamis: settings, discount_rules, payment_accounts, document_templates + audit log perubahan aturan.
- [x] Halaman Pengaturan admin (Filament) dan Simulasi Tagihan.

## Fase 2 — Undangan & Rekrutmen (Admin)
- [x] CRUD sekolah, undangan, log follow-up, template pesan.
- [x] Magic link undangan, generator surat PDF.
- [x] Klaim undangan otomatis oleh sekolah (tautan → login → konfirmasi → LOI terisi), status klaim terlihat di panel admin.
- [x] Kelola akun pendaftar per sekolah dari panel admin (tambah/lepas tautan, khusus super admin).

## Fase 3 — Portal Pendaftar
- [x] Design tokens + layout publik + portal.
- [x] Dashboard progres, LOI, tim, roster, validasi.
- [x] Unggah berkas (disk privat), status verifikasi.
- [x] Prefill LOI dari undangan, badge "Undangan Jalur Prestasi", portal tidak menampilkan label divisi untuk tim non-undangan.

## Fase 4 — Verifikasi & Keuangan
- [x] Antrian verifikasi admin, tolak/setujui dengan catatan.
- [x] PricingService (biaya + diskon dinamis), invoice dengan snapshot, bukti bayar, tombol terbitkan ulang.
- [x] EligibilityChecker (block/warn) dan penandaan tim needs_review.
- [x] Ekspor Excel/PDF (roster, rekap peserta).

## Fase 5 — Seeding & Pertandingan
- [x] Penetapan pot, drawing grup, bagan.
- [x] Jadwal, skor, klasemen.

## Fase 6 — Hardening & Rilis
- [x] Audit keamanan, retensi data, backup, monitoring.
- [x] Pemisahan URL & otorisasi ketat Portal Pendaftar vs Panel Admin (`/admin-jambore`, configurable via `ADMIN_PANEL_PATH`).
- [x] Panduan deployment server, UAT dengan panitia, rilis.
- [x] Foto profil pemain di Tahap 2 (opsional saat input, wajib sebelum kunci roster; disembunyikan dari Tahap 3). Lihat D-14.
- [x] Perombakan Tahap Berkas: card per kategori, impor ZIP massal (maks 25 MB) dengan pratinjau pemetaan NISN, isi per pemain per slot, aturan lewati/ganti per status, KK level sekolah. Lihat D-19.
- [x] Pembukaan kembali tim ditolak oleh panitia (REJECTED → DRAFT) dari antrian verifikasi Filament, banner penjelasan di portal. Lihat D-20.
- [ ] Lanjutan (belum dikerjakan): edit data pemain oleh admin, pembuatan ID card.
