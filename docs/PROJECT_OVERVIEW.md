# Gambaran Besar Proyek

## Tujuan
Menggantikan proses manual (PDF, WhatsApp, formulir cetak) dengan sistem web untuk merekrut sekolah, menerima pendaftaran, memverifikasi roster, dan menyiapkan seeding Basketball Jamboree Kaina Indonesia 2027.

## Pengguna
| Peran | Deskripsi |
|---|---|
| Super Admin | Pengaturan turnamen, pengguna, keuangan. |
| Panitia | Undangan, verifikasi berkas, seeding, logistik. |
| Registrant | Manajer/pelatih/wakasek sekolah. Mengisi LOI, roster, berkas, bayar. |
| Publik | Melihat info turnamen dan daftar peserta. |

## Alur utama
1. Admin mengelola database target sekolah (Bagian 1 PDF) dan membuat **undangan** jalur prestasi (seeded).
2. Sekolah mendaftar/masuk, mengisi **LOI** (batas 14 Des 2026) dan memilih kategori tim serta paket layanan.
3. Admin mengonfirmasi kuota. Sistem membuat **invoice**.
4. Sekolah mengisi **roster** (maks 12 pemain, 3 ofisial per tim) dan unggah berkas (batas 10 Jan 2027).
5. Panitia **memverifikasi** per pemain/berkas: disetujui atau ditolak dengan catatan.
6. Panitia menetapkan **pot** (1/2/3) dan melakukan **drawing** grup.
7. Technical meeting (22/23 Jan), turnamen 24–30 Jan. Jadwal dan skor (Fase lanjutan).

## Jalur masuk
- **Undangan prestasi (seeded)**: sekolah dari database target, dapat pot 1/2 dan prioritas slot.
- **Pendaftar umum (Pot 3)**: mendaftar sendiri, lolos verifikasi administrasi.

> Mode pendaftaran (`open`/`invite_only`/`hybrid`) diatur admin per turnamen. Default `hybrid`. Lihat `DECISIONS.md` D-01.

## Kategori
Jenjang SD/SMP/SMA (sederajat) × Putra/Putri = 6 kategori. Per tim: maks 12 pemain, 3 ofisial.

## Paket layanan (kontingen luar daerah)
Akomodasi hotel rekanan, shuttle lokal (Stasiun Jatibarang/Cirebon), meal box harian, LO khusus. Diskon multi-tim berlaku untuk sekolah yang mengirim ≥ 2 tim.

## Seeding
- Pot 1: juara bertahan/juara utama regional. Sisi bracket berlawanan.
- Pot 2: runner-up/semifinalis. Disebar, hindari satu daerah di grup yang sama.
- Pot 3: pendaftar umum/kuda hitam. Diundi acak ke slot tersisa.

## Ruang lingkup
**MVP (wajib)**: auth & role, database sekolah, undangan & pelacakan follow-up, LOI, tim, roster, berkas, verifikasi, paket layanan, invoice & bukti bayar, ekspor, PDF surat/roster.
**Fase lanjutan**: pot & drawing otomatis, grup & jadwal, input skor, klasemen, notifikasi WhatsApp.
**Di luar lingkup (sementara)**: payment gateway otomatis, live streaming, aplikasi mobile native.

## Prinsip: aturan dinamis oleh admin
Biaya, diskon, kelayakan, tenggat, kuota, rekening, template surat, branding, dan retensi data semuanya dikonfigurasi admin dan disimpan di database. Alur status tetap di kode. Lihat `DECISIONS.md`.

## Catatan data PDF yang bermasalah
- Diskon tidak konsisten: Bagian 2 (15–20% tim ke-2 dst) vs Fact Sheet (10–15% untuk ≥2 tim). Ditangani lewat `discount_rules` yang diatur admin.
- Bagian 4 (draf WhatsApp) tidak ada di PDF. Template pesan dibuat ulang di sistem (`message_templates`).
- Nominal biaya registrasi masih `[Nominal]`. Jangan isi angka tebakan.
