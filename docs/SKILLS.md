# Skill Eksternal

Pengguna ingin memakai empat repo berikut sebagai skill agen. Repo-repo ini **belum diaudit**. Agen wajib memeriksa dulu.

| Repo | Tujuan di proyek ini |
|---|---|
| https://github.com/mattpocock/skills.git | Disiplin rekayasa perangkat lunak umum (perencanaan, TDD, review). |
| https://github.com/blader/humanizer.git | Menulis teks (surat, template WA, email, microcopy) agar natural, tidak kaku/terkesan AI. |
| https://github.com/emilkowalski/skills.git | Desain & rekayasa UI, polesan animasi/interaksi. Dipakai untuk gaya Apple di `DESIGN.md`. |
| https://github.com/DietrichGebert/ponytail.git | Belum diketahui fungsinya. Agen harus membaca README-nya dan melaporkan. |

## Prosedur wajib
1. Clone tiap repo ke folder sementara **di luar proyek** (mis. `~/tmp-skills/<nama>`). Jangan clone ke dalam proyek, jangan jadikan sebagai remote proyek.
2. Baca README dan semua file skill (`SKILL.md`, skrip, hook). Cari perintah berisiko: `curl | sh`, akses jaringan tak jelas, baca `.env`, hapus file, kirim data keluar.
3. Buat laporan singkat per repo: fungsi, relevansi untuk Laravel/PHP, risiko, rekomendasi pasang/tidak.
4. **Tunggu persetujuan pengguna.** Lalu salin hanya skill yang disetujui ke folder skill agen sesuai konvensi Antigravity (verifikasi path yang benar, mis. `.agent/skills/<nama>/`), simpan juga catatan sumber dan commit hash di `docs/SKILLS.md`.
5. Skill yang berorientasi TypeScript/Node dipakai sebagai prinsip saja, bukan untuk mengubah stack proyek.

## Catatan pemakaian
- **Humanizer**: terapkan pada template surat, pesan WhatsApp, email, dan teks UI. Jangan pada teks hukum/LOI yang harus baku.
- **Skill desain**: terapkan pada portal pendaftar dan halaman publik.
- **Skill engineering**: terapkan pada alur kerja (rencana, test, review), tetap patuhi `AGENTS.md` bila ada konflik.

## Log audit (diisi agen)
| Repo | Commit hash | Tanggal audit | Keputusan |
|---|---|---|---|
| | | | |
