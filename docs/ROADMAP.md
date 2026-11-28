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
- [ ] CRUD sekolah, undangan, log follow-up, template pesan.
- [ ] Magic link undangan, generator surat PDF.

## Fase 3 — Portal Pendaftar
- [ ] Design tokens + layout publik + portal.
- [ ] Dashboard progres, LOI, tim, roster, validasi.
- [ ] Unggah berkas (disk privat), status verifikasi.

## Fase 4 — Verifikasi & Keuangan
- [ ] Antrian verifikasi admin, tolak/setujui dengan catatan.
- [ ] PricingService (biaya + diskon dinamis), invoice dengan snapshot, bukti bayar, tombol terbitkan ulang.
- [ ] EligibilityChecker (block/warn) dan penandaan tim needs_review.
- [ ] Ekspor Excel/PDF (roster, rekap peserta).

## Fase 5 — Seeding & Pertandingan
- [ ] Penetapan pot, drawing grup, bagan.
- [ ] Jadwal, skor, klasemen.

## Fase 6 — Hardening & Rilis
- [ ] Audit keamanan, retensi data, backup, monitoring.
- [ ] UAT dengan panitia, deploy.
