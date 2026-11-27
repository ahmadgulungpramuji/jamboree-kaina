# AGENTS.md — Aturan Kerja Agen (Basketball Jamboree Kaina Indonesia 2027)

Baca file ini sebelum mengerjakan apa pun. Baca juga `docs/PROJECT_OVERVIEW.md` untuk gambaran besar.
Keputusan terkini ada di `docs/DECISIONS.md` (aturan dinamis oleh admin). Dokumen sumber bisnis: `docs/source/Paket_Undangan_Basketball_Jamboree_Kaina_Indonesia_2027-v2.pdf`.

## 1. Tentang proyek
Sistem pendaftaran turnamen basket antar sekolah (SD/SMP/SMA, putra & putri) dengan dua sisi:
- **Admin/Panitia**: kelola undangan sekolah, verifikasi pendaftaran dan berkas, seeding/drawing, paket layanan, keuangan.
- **Pendaftar (sekolah)**: konfirmasi keikutsertaan (LOI), kelola tim dan roster, unggah berkas, pilih paket, bayar.

Turnamen: 24–30 Januari 2027, GOR Darma Ayu, Kab. Indramayu. Tenggat penting: LOI 14 Des 2026, roster 10 Jan 2027.

## 2. Stack (wajib)
- PHP 8.3+, **Laravel** (versi stabil terbaru, cek dulu sebelum scaffold), **MySQL 8**.
- Admin panel: **Filament** (versi stabil terbaru yang kompatibel).
- Portal pendaftar: **Blade + Livewire + Tailwind CSS**, dirancang khusus (bukan Filament).
- Role/izin: `spatie/laravel-permission`. PDF: `barryvdh/laravel-dompdf`. Excel: `maatwebsite/excel`.
- Test: **Pest**. Style: **Laravel Pint**. Analisis statis: **Larastan** (level 6+).
- Queue: driver `database` dulu. Jangan menambah dependensi besar tanpa persetujuan.

## 3. Alur kerja (wajib)
1. **Rencana dulu, kode kemudian.** Untuk tugas non-trivial, tulis rencana singkat dan tunggu persetujuan pengguna.
2. Kerjakan per fase di `docs/ROADMAP.md`. Jangan loncat fase.
3. Satu perubahan = satu commit kecil, format Conventional Commits (`feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`).
4. Branch per fitur (`feat/nama-fitur`). Jangan commit langsung ke `main` setelah Fase 0.
5. Sebelum menyatakan selesai: `vendor/bin/pint`, `vendor/bin/pest`, `vendor/bin/phpstan` harus lolos.
6. Setiap keputusan penting yang mengubah skema atau alur dicatat di `docs/DECISIONS.md`.
7. Jika ada yang ambigu soal aturan bisnis, **tanya pengguna**. Jangan menebak angka (biaya, diskon, batas usia).

## 4. Konvensi kode
- `declare(strict_types=1);` di semua file PHP baru.
- Controller tipis. Logika bisnis di `app/Actions` atau `app/Services`. Validasi di Form Request.
- Gunakan Eloquent relation, Policy untuk otorisasi, Enum PHP untuk status (`app/Enums`).
- Migrasi: foreign key eksplisit, index pada kolom filter, `softDeletes` pada tabel utama. Jangan edit migrasi yang sudah di-commit; buat migrasi baru.
- Cegah N+1 (`Model::preventLazyLoading()` di non-production).
- Nama tabel/kolom bahasa Inggris, snake_case. Teks UI dan pesan validasi **Bahasa Indonesia** (`lang/id`).
- Zona waktu `Asia/Jakarta`, locale `id`. Uang disimpan sebagai integer rupiah, bukan float.
- **Aturan bisnis dinamis oleh admin.** Biaya, diskon, tenggat, kuota, aturan kelayakan, rekening, template surat, warna/logo, retensi data dikelola admin lewat panel Filament dan disimpan di database (`categories`, `discount_rules`, `payment_accounts`, `document_templates`, `settings`). **Jangan hardcode.** Pengecualian: alur status tetap di kode (Enum + transisi eksplisit).
- Invoice menyimpan **snapshot** nominal/diskon saat terbit; perubahan aturan hanya berlaku ke invoice baru.
- Setiap perubahan aturan/harga/diskon wajib tercatat di audit log (siapa, kapan, nilai lama, nilai baru). Hanya `super_admin` boleh mengubahnya.
- Template surat/pesan memakai placeholder daftar putih dan penggantian string. **Dilarang** merender Blade/kode dari input admin.

## 5. Keamanan & privasi (tidak bisa ditawar)
Sistem menyimpan data anak di bawah umur (NISN, akta kelahiran, KK, foto). Patuhi UU PDP.
- Berkas pribadi disimpan di **disk privat** (bukan `public`), diakses lewat route bertanda tangan/ber-Policy.
- Pendaftar hanya boleh melihat data sekolahnya sendiri (Policy + global scope).
- Validasi unggahan: tipe MIME, ukuran maks, nama file di-randomize, jangan percaya ekstensi.
- Jangan commit `.env`, kredensial, atau data nyata. Seeder hanya memakai data dummy kecuali data sekolah publik dari PDF.
- Rate limiting pada login, registrasi, dan unggah. CSRF aktif. Gunakan HTTPS di produksi.
- Catat aksi sensitif (verifikasi, tolak, ubah status, unduh berkas) di `activity_logs`.
- Siapkan perintah artisan untuk menghapus/anonimkan berkas pemain setelah masa retensi.

## 6. UI/UX
Ikuti `docs/DESIGN.md` (gaya Apple: bersih, lega, tipografi kuat, gerak halus). Portal pendaftar harus nyaman di ponsel (mayoritas pelatih/manajer memakai HP). Aksesibel: kontras cukup, label jelas, `prefers-reduced-motion` dihormati.

## 7. Skill eksternal
Lihat `docs/SKILLS.md`. Skill pihak ketiga **harus diaudit sebelum dipasang**. Jangan menjalankan skrip dari repo luar tanpa dibaca dan disetujui pengguna.

## 8. Git & GitHub
- Repo proyek ini harus **repo baru milik pengguna**, bukan fork/clone dari repo skill.
- Repo skill di-clone ke folder sementara **di luar** proyek (mis. `~/tmp-skills`), bukan ke dalam proyek.
- Buat repo baru **private** lewat `gh repo create` hanya setelah pengguna mengonfirmasi nama repo dan akun GitHub.
- Jangan pernah `git push --force` ke `main`.

## 9. Bahasa
Komunikasi dengan pengguna: Bahasa Indonesia. Komentar kode dan nama identifier: Inggris. Dokumentasi: Indonesia.

## 10. Definition of Done
Fitur selesai jika: berjalan, ada test, lolos Pint/Pest/Larastan, Policy otorisasi terpasang, UI responsif, teks Indonesia, dan dicatat di roadmap.
