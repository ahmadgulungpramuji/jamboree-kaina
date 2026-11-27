# Panduan Desain (Gaya Apple)

Berlaku terutama untuk **portal pendaftar dan halaman publik**. Admin (Filament) cukup dikustomisasi warna dan logo.

## Prinsip
- **Kejelasan**: satu tujuan per layar, hierarki visual tegas, banyak ruang kosong.
- **Ketenangan**: palet netral (putih, abu sangat muda, hitam lembut) + satu warna aksen (usulan oranye basket atau biru; konfirmasi ke pengguna).
- **Tipografi**: font sistem (`-apple-system, "SF Pro", Inter, system-ui`), judul besar dengan tracking rapat, teks isi 16–17px, line-height 1.5.
- **Bentuk**: sudut membulat besar (12–20px), bayangan sangat halus, border tipis 1px, permukaan kartu bersih. Efek blur/kaca hanya untuk navbar dan sheet.
- **Gerak**: transisi 150–300ms, easing halus (`cubic-bezier(0.32, 0.72, 0, 1)`), hanya untuk transform/opacity. Gerak punya makna (muncul, berpindah, konfirmasi), bukan hiasan. Hormati `prefers-reduced-motion`.
- **Interaksi**: target sentuh ≥ 44px, umpan balik instan (state hover/pressed/focus), skeleton saat memuat, pesan error spesifik dan ramah, bukan "Terjadi kesalahan".
- **Mode gelap**: dukung lewat CSS variables.
- **Mobile-first**: banyak pengguna memakai HP. Tabel roster berubah menjadi kartu di layar kecil.

## Komponen kunci
Stepper progres pendaftaran, kartu status tim, tabel roster editable, uploader berkas dengan pratinjau dan status, banner tenggat (hitung mundur), sheet/modal konfirmasi, toast.

## Tugas agen
Sebelum membangun UI, baca skill desain yang disetujui (lihat `SKILLS.md`), buat token desain (warna, radius, spasi, tipografi) di `resources/css` sebagai CSS variables, lalu bangun komponen Blade/Livewire reusable. Jangan menyalin aset/logo Apple.
