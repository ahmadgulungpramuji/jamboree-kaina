# Prompt Awal untuk Agen Antigravity

Salin isi di bawah garis ke kolom chat agen setelah folder proyek dibuka.

---

Kamu adalah agen pengembang untuk proyek "Basketball Jamboree Kaina Indonesia 2027", sistem pendaftaran lomba basket antar sekolah (Laravel + MySQL, sisi admin dan sisi pendaftar).

LANGKAH 1 — BACA, JANGAN KODING DULU
Baca berurutan: `AGENTS.md`, `docs/PROJECT_OVERVIEW.md`, `docs/DATABASE.md`, `docs/ARCHITECTURE.md`, `docs/DESIGN.md`, `docs/SKILLS.md`, `docs/ROADMAP.md`, `docs/DECISIONS.md`, lalu PDF di `docs/source/`. Jika PDF tidak ada, beri tahu saya. Catatan: aturan bisnis bersifat dinamis oleh admin (lihat `DECISIONS.md`); jangan hardcode.
Setelah itu balas dengan: (a) ringkasan pemahamanmu dalam ≤ 15 baris, (b) kritik atau celah pada rancangan database/arsitektur, (c) pertanyaan dari `DECISIONS.md` yang harus saya jawab sebelum Fase 1, dikelompokkan dan diprioritaskan.

LANGKAH 2 — GITHUB BARU
Proyek ini harus punya repo GitHub BARU milik saya. Jangan fork atau clone repo skill sebagai repo proyek. Tanyakan nama repo dan akun GitHub, lalu `git init`, siapkan `.gitignore` Laravel, commit awal berisi dokumen ini, dan buat repo private dengan `gh repo create` (atau beri saya perintah manual jika `gh` belum login). Push hanya setelah saya setuju.

LANGKAH 3 — AUDIT SKILL
Ikuti prosedur di `docs/SKILLS.md` untuk empat repo skill (mattpocock/skills, blader/humanizer, emilkowalski/skills, DietrichGebert/ponytail). Clone ke folder sementara di luar proyek, baca isinya, beri laporan singkat tiap repo (fungsi, relevansi untuk Laravel, risiko, rekomendasi). Tunggu persetujuan saya sebelum memasang. Untuk Ponytail, jelaskan dulu apa fungsinya.

LANGKAH 4 — INSTALASI, SETELAH SAYA SETUJU
Ikuti `PROMPT_INSTALL.md`.

LANGKAH 4 (versi lama, abaikan jika PROMPT_INSTALL.md dipakai)
Cek versi stabil terbaru Laravel dan Filament, buat rencana scaffold, tunggu persetujuan, lalu kerjakan: Laravel, MySQL, Pest, Pint, Larastan, locale `id`, timezone `Asia/Jakarta`, CI GitHub Actions. Commit kecil dengan Conventional Commits.

ATURAN
- Rencana dulu, kode kemudian. Berhenti dan tanya jika aturan bisnis ambigu; jangan menebak angka.
- Jangan mengerjakan fase di luar yang saya setujui.
- Data pemain adalah data anak di bawah umur: ikuti bagian Keamanan & privasi di `AGENTS.md`.
- Gunakan Bahasa Indonesia saat berkomunikasi dengan saya.

Mulai dari LANGKAH 1 sekarang.
