# Implementation Plan: Divisi Undangan (36 Sekolah) vs Jalur Umum (Langsung Gugur), Skema Deposit, & Halaman Bagan Pendaftar

> Dokumen ini dirancang sebagai prompt/panduan implementasi lengkap yang siap dilanjutkan di obrolan baru.

---

## 1. Ringkasan Kebutuhan Bisnis

1. **Pemisahan Kompetisi per Tim (bukan hanya per Sekolah):**
   - Terdapat **36 slot sekolah undangan** lintas 6 kategori (SD Putra/Putri, SMP Putra/Putri, SMA Putra/Putri — daftar lengkap di Bagian 7).
   - Satu sekolah dapat memiliki tim yang termasuk undangan dan tim lain yang bukan undangan (misalnya: diundang di **SMA Putra** saja, lalu mendaftarkan **SMA Putri** atau **Tim B** di jalur umum; atau admin memindahkan status tim tertentu).
   - Oleh karena itu, penanda divisi kompetisi (`invited` vs `open`) **wajib berada di level `teams`**, bukan hanya di `registrations`.
2. **Perbedaan Format Pertandingan:**
   - **Divisi Undangan (`invited`):** Menggunakan **sistem setengah kompetisi (fase grup dengan sistem poin)** terlebih dahulu, kemudian dilanjutkan ke fase gugur (knockout).
   - **Divisi Non-Undangan / Umum (`open`):** Menggunakan **sistem langsung gugur (single elimination / knockout)**.
3. **Skema Biaya & Cash Deposit (Bagian 2.2 Dokumen Sumber):**
   - **Tim Undangan:** Biaya registrasi **GRATIS (Rp 0)**, namun dikenakan **Cash Deposit Rp 500.000 / tim / kategori** yang dikembalikan saat daftar ulang (nominal & aturan tetap dikelola dinamis dari admin/database).
   - **Tim Non-Undangan:** Biaya registrasi normal per kategori + aturan diskon multi-tim yang dikelola admin.
4. **Tampilan di Portal Pendaftar (Halaman Baru):**
   - Pendaftar **tidak melihat label divisi** ("Undangan" / "Umum").
   - Tambahkan halaman baru di Portal Pendaftar (mis. `/portal/bagan`) yang menampilkan **bagan / jadwal lengkap untuk setiap tim yang didaftarkan** oleh sekolah tersebut (termasuk *Tim A* dan *Tim B* secara terpisah bila berbeda grup/bagan), lengkap dengan daftar lawan, skor, dan progres bagan.

---

## 2. Kondisi Codebase Saat Ini (Baseline)

- Multi-tim per kategori (`Tim A`, `Tim B`) dan `max_teams_per_school` (default `2`) **sudah diimplementasikan** di `teams`, `SubmitLoi`, `Dashboard`, `tab-loi.blade.php`, dan `loi.blade.php`.
- `Registration` memiliki `entry_path` (`App\Enums\EntryPath`: `INVITED` | `OPEN`).
- `Invitation` memiliki `school_id`, `status`, `is_seeded`, `suggested_pot`, `token` — namun **belum** membatasi kategori spesifik yang diundang.
- `DrawGroups` (`app/Actions/DrawGroups.php`) dan `TournamentGroup` hanya memfilter `category_id` tanpa memisahkan divisi.
- `TournamentMatch` dan `StandingCalculator` sudah ada untuk fase grup; belum ada generator bagan gugur penuh untuk divisi `open` dan belum ada halaman bagan khusus di portal pendaftar.

---

## 3. Perubahan Skema Database (Migrasi Baru)

Buat migrasi baru (mis. `2026_12_09_100001_add_competition_division_and_deposit_support.php`):

1. **Tabel `teams`:**
   - Tambah `string('competition_division', 20)->default('open')->after('team_label')` (nilai: `'invited'` | `'open'`, indexed bersama `category_id`).
2. **Tabel `invitations`:**
   - Tambah `json('invited_category_ids')->nullable()->after('suggested_pot')` — menyimpan daftar `category_id` yang diundang untuk sekolah tersebut (jika `null`, berarti seluruh kategori yang dipilih sekolah dianggap eligible; jika diisi, hanya kategori dalam daftar tersebut yang otomatis `invited`).
   - Tambah `boolean('second_team_invited')->default(false)->after('invited_category_ids')` — menentukan apakah Tim B di kategori yang sama ikut `invited` atau otomatis `open`.
3. **Tabel `tournament_groups` & `tournament_matches`:**
   - Tambah `string('division', 20)->default('invited')->after('category_id')` pada `tournament_groups` dan `tournament_matches` agar grup & pertandingan divisi `invited` dan `open` tidak pernah bercampur.
   - Tambah `unsignedInteger('round_number')->nullable()` dan `unsignedInteger('match_order')->nullable()` dan `foreignId('next_match_id')->nullable()->constrained('tournament_matches')->nullOnDelete()` (bila belum ada) pada `tournament_matches` untuk menyusun pohon bagan sistem gugur (bracket tree).
4. **Tabel `categories` / `tournaments` / `invoices` (untuk skema Deposit):**
   - Di `tournaments` (atau `categories`): tambah `unsignedBigInteger('invited_deposit_amount')->default(500000)` dan `boolean('invited_registration_free')->default(true)` agar dapat diubah admin tanpa hardcode.
   - Di `invoices`: tambah `unsignedBigInteger('deposit_total')->default(0)->after('discount_total')` dan di `invoice_items` tambah `string('item_type', 30)->default('registration')` (`'registration'` | `'deposit'` | `'service'`).

---

## 4. Enum, Model, & Logika Bisnis

### 4.1 Enum & Model
- Gunakan `App\Enums\EntryPath` (atau buat `App\Enums\CompetitionDivision`: `INVITED = 'invited'`, `OPEN = 'open'` dengan helper label untuk admin).
- **`Team.php`:** tambah `competition_division` ke `$fillable` & `casts()`.
- **`Invitation.php`:** tambah `invited_category_ids` (`array`), `second_team_invited` (`boolean`).
- **`TournamentGroup.php` & `TournamentMatch.php`:** tambah `division`, `round_number`, `match_order`, `next_match_id`, serta relasi `nextMatch()` / `previousMatches()`.

### 4.2 Auto-Assign Divisi di `SubmitLoi.php` (Hybrid Model)
- Saat `SubmitLoi` membuat tim baru:
  - Cek apakah `registration->entry_path === EntryPath::INVITED` dan `registration->invitation` aktif.
  - Jika ya, cek apakah `$category->id` termasuk `invitation->invited_category_ids` (atau `null` = semua kategori) DAN cek slot (`$slotIdx === 0 || $invitation->second_team_invited`).
  - Jika memenuhi → `competition_division = 'invited'`; selain itu → `'open'`.
  - **Penting:** Untuk tim yang **sudah ada** (`existingTeam`), pertahankan nilai `competition_division` yang sudah ada agar override manual dari admin di Filament tidak tertimpa saat pendaftar memperbarui LOI!

### 4.3 Pricing & Invoice (`PricingService.php` & `GenerateInvoice.php`)
- Pisahkan perhitungan tim `invited` vs `open` (atau terima breakdown per tim):
  - Tim `invited` (jika `tournament.invited_registration_free === true`): biaya registrasi = `Rp 0`, ditambah item `Cash Deposit (Dikembalikan saat daftar ulang)` sebesar `tournament.invited_deposit_amount` (default `Rp 500.000`).
  - Tim `open`: biaya registrasi = `category.fee` + diskon multi-tim (`DiscountRule`).
- Simpan snapshot lengkap di `invoices` & `invoice_items` (termasuk `deposit_total`).

### 4.4 Drawing Grup (`DrawGroups.php`) & Generator Bagan Gugur (`GenerateKnockoutBracket.php`)
1. **Update `DrawGroups.php`:**
   - Tambahkan parameter `string $division = 'invited'`.
   - Query `Team` memfilter `where('category_id', $category->id)->where('competition_division', $division)`.
   - Reset `TournamentGroup` hanya untuk `(category_id, division)`.
   - Pertahankan aturan pemisahan kota & pemisahan `registration_id` (agar Tim A & Tim B dari sekolah yang sama tidak satu grup).
2. **Buat `GenerateKnockoutBracket.php`:**
   - Menerima `Category $category` dan `string $division = 'open'` (atau dipakai juga untuk babak gugur lanjutan divisi `invited`).
   - Hitung ukuran bracket pangkat 2 terdekat ($2, 4, 8, 16, 32, \dots$), acak/pisahkan sekolah yang sama di ronde awal, buat `TournamentMatch` untuk seluruh ronde (`Round 1`, `Perempat Final`, `Semifinal`, `Final`) dengan `next_match_id` terhubung, serta otomatis meloloskan tim yang mendapat *BYE*.

---

## 5. Panel Admin (Filament)

1. **`InvitationResource`:**
   - Tambah field `Select::make('invited_category_ids')->multiple()` (pilih kategori undangan sekolah) dan toggle `second_team_invited`.
2. **`TeamResource` / `RegistrationResource` TeamsRelationManager:**
   - Tambah kolom badge `competition_division` (`Divisi Undangan` / `Divisi Umum`).
   - Tambah **SelectColumn / Action** ubah cepat dan **BulkAction** (*"Tandai sebagai Divisi Undangan"* & *"Tandai sebagai Divisi Umum"*) agar admin mudah menangani pengecualian tanpa menandai satu-satu dari nol.
3. **`TournamentGroupResource` / Halaman Drawing Admin:**
   - Pisahkan aksi **Drawing Fase Grup (Divisi Undangan)** dan **Generate Bagan Gugur (Divisi Umum)**.
4. **`TournamentResource`:**
   - Tambah input `invited_registration_free` & `invited_deposit_amount` di tab Pengaturan Biaya.

---

## 6. Halaman Baru Portal Pendaftar (Bagan & Jadwal Tim)

- **Route & Controller/Livewire:**
  - Tambah route terautentikasi (middleware `auth`, Policy sekolah sendiri): `GET /portal/bagan` → `App\Livewire\Portal\TeamBrackets` (atau controller + Blade).
  - Tambah tombol/tautan navigasi dari `portal/dashboard.blade.php` (mis. *"Lihat Bagan & Jadwal Tim"*).
- **Aturan Tampilan (Wajib):**
  - **Tanpa label divisi** (jangan tampilkan teks *"Divisi Undangan"* atau *"Divisi Umum"*).
  - Tampilkan tab/selector untuk setiap tim milik sekolah (mis. `SMA Putra · Tim A`, `SMA Putra · Tim B`, `SMA Putri`).
  - Untuk tim yang berada di fase grup (`tournament_group_id !== null`): tampilkan **Klasemen Grup** (semua tim di grup tersebut + poin/selisih) dan **Daftar Pertandingan** (lawan, jadwal, lapangan, skor) + bagan lanjutan bila sudah masuk knockout.
  - Untuk tim yang berada di sistem gugur (`tournament_group_id === null` & ada di `tournament_matches` knockout): tampilkan **Pohon Bagan Lengkap (Bracket View)** dari Ronde 1 hingga Final, menyoroti jalur/posisi tim sekolah tersebut sehingga pendaftar bisa melihat siapa lawan di babak pertama dan calon lawan di babak berikutnya.
  - Jika drawing belum dilaksanakan panitia, tampilkan empty state yang ramah: *"Bagan dan jadwal pertandingan sedang disusun panitia."*

---

## 7. Data Seeder 36 Slot Sekolah Undangan (Bagian 1 Dokumen Sumber)

Buat/perbarui `InvitedSchoolsSeeder` (membuat/update `School` + `Invitation` dengan `invited_category_ids` yang tepat untuk setiap sekolah):

- **A. SMA Putra (8):**
  1. SMAN 9 Kota Bandung — Jl. LMU I Suparmin No. 1A, Kel. Pajajaran, Kec. Cicendo, Kota Bandung
  2. SMA BPK Penabur Kota Cirebon — Jl. Dr. Cipto Mangunkusumo No. 24, Kel. Pekiringan, Kota Cirebon
  3. SMAN 11 Garut — Jalan Siliwangi No 2 Kelurahan Regol (dekat pakuwon) Kecamatan Garut Kota Kabupaten Garut Jawa Barat 44114
  4. SMAN 1 Sindang Indramayu — Jl. MT. Haryono, Kel. Sindang, Kec. Sindang, Kab. Indramayu, Jawa Barat
  5. SMAN 1 Indramayu — Jl. Soekarno-Hatta No. 2, Kel. Pekandangan, Kab. Indramayu
  6. SMAN 1 Kota Cirebon — Jl. Dr. Wahidin Sudirohusodo No. 81, Kota Cirebon
  7. SMAN 2 Majalengka — Jenderal Ahmad Yani No. 2, Kelurahan Majalengka Kulon, Kecamatan Majalengka, Kabupaten Majalengka
  8. SMAN 2 Kuningan — Jl. Aruji Kartawinata No. 16, Kelurahan Kuningan, Kabupaten Kuningan
- **B. SMA Putri (8):**
  1. Global Prestasi School Kota Bandung — Allegro Altura Complex, Jl. Citra Green, Kel. Ciumbuleuit, Kota Bandung
  2. SMA BPK Penabur Kota Cirebon — (sama dengan A.2)
  3. SMAN 11 Garut — (sama dengan A.3)
  4. SMAN 1 Sindang Indramayu — (sama dengan A.4)
  5. SMAN 1 Indramayu — (sama dengan A.5)
  6. SMAN 1 Kota Cirebon — (sama dengan A.6)
  7. SMAN 2 Majalengka — (sama dengan A.7)
  8. SMAN 2 Kuningan — (sama dengan A.8)
- **C. SMP Putra (5):**
  1. SMPN 5 Kota Bandung — Jl. Sumatera No. 40, Kel. Merdeka, Kec. Sumur Bandung, Kota Bandung, Jawa Barat 40113
  2. SMPN 1 Kota Cirebon — Jl. Siliwangi No.125 Kota Cirebon
  3. SMPN 4 Garut — Jl. Ahmad Yani no 160 Kelurahan Ciwalen Kecamatan Garut Kabupaten Garut Jawa Barat 44116
  4. SMPN 2 Sindang Indramayu — Jl. Murahnara No. 5, Desa Penganjang, Kec. Sindang, Kab. Indramayu, Jawa Barat 45221
  5. SMPN 1 Balongan Indramayu — Jl. Raya Sukaurip No. 35, Desa Balongan, Kabupaten Indramayu
- **D. SMP Putri (5):**
  1. SMPN 2 Kota Bandung — Jl. Sumatera No. 42, Kel. Merdeka, Kec. Sumur Bandung, Kota Bandung, Jawa Barat 40113
  2. SMPN 1 Kota Cirebon — (sama dengan C.2)
  3. SMPN 3 Kota Purwakarta — Gg. SMP 3, Kel. Nagri Tengah, Kec. Purwakarta, Kab. Purwakarta, Jawa Barat 41114
  4. SMPN 2 Sindang Indramayu — (sama dengan C.4)
  5. SMPN Unggulan Indramayu — Jl. Raya Terusan Sindang, Desa Terusan, Kec. Sindang, Kab. Indramayu, Jawa Barat 45224
- **E. SD Putra (5):**
  1. SD Pelita Bangsa Kota Cirebon — Komplek Taman Cipto, Jl. Terusan Cipto Blok A1 Kav. 6–7, Kel. Pekiringan, Kec. Kesambi, Kota Cirebon, Jawa Barat 45131
  2. SD Islam Al-Azhar 3 Kota Cirebon — Jl. Kampung Melati No. 7, RT 003/RW 004, Kel. Kesambi, Kec. Kesambi, Kota Cirebon, Jawa Barat 45134
  3. SDN Kebon Baru 4 Cirebon — Jl. Veteran No. 25, Kel. Kebonbaru, Kec. Kejaksan, Kota Cirebon, Jawa Barat 45123
  4. SD Negeri Unggulan Indramayu — Jl. Tanjung Pura Kelurahan Kepandean Kecamatan Indramayu Kabupaten Indramayu, Jawa Barat
  5. SDIT Al Urwatul Wutsqa — Jl. Sempurna No. 32, Desa Terusan, Kec. Sindang, Kab. Indramayu, Jawa Barat 45224
- **F. SD Putri (5):**
  1. SD Pelita Bangsa Kota Cirebon — (sama dengan E.1)
  2. SD Islam Al-Azhar 3 Kota Cirebon — (sama dengan E.2)
  3. SDN Kebon Baru 4 Cirebon — (sama dengan E.3)
  4. MI PUI Indramayu (MIS PUI Dermayu) — Jl. Ismail No. 6, Desa Dermayu, Kec. Sindang, Kab. Indramayu, Jawa Barat 45216
  5. SDN 5 Margadadi — Jl. Letjen S Parman No.4 Kelurahan Margadadi Kecamatan Indramayu, Kabupaten Indramayu

*(Catatan seeder: sekolah yang muncul di Putra & Putri—mis. SMA BPK Penabur Cirebon, SMAN 11 Garut, SMAN 1 Sindang, SMAN 1 Indramayu, SMAN 1 Cirebon, SMAN 2 Majalengka, SMAN 2 Kuningan, SMPN 1 Cirebon, SMPN 2 Sindang, SD Pelita Bangsa, SD Al-Azhar 3, SDN Kebon Baru 4—digabung menjadi 1 record `School` + 1 record `Invitation` dengan `invited_category_ids` berisi kedua kategori tersebut).*

---

## 8. Urutan Eksekusi & Checklist Verifikasi

1. Buat & jalankan migrasi skema baru (`teams.competition_division`, `invitations.invited_category_ids`, `tournament_groups/matches.division`, `deposit` fields).
2. Update Enum & Model (`Team`, `Invitation`, `TournamentGroup`, `TournamentMatch`, `Tournament`, `Invoice`).
3. Update `SubmitLoi` (auto-assign divisi per tim + jaga override admin).
4. Update `PricingService` & `GenerateInvoice` (gratis + cash deposit untuk `invited`, tarif normal + diskon untuk `open`).
5. Update `DrawGroups` (filter per divisi) & buat `GenerateKnockoutBracket`.
6. Update Filament Admin (`InvitationResource`, `TeamResource`/relation manager, `TournamentResource`, `TournamentGroupResource`).
7. Buat halaman baru Portal Pendaftar (`/portal/bagan`) menampilkan bagan & jadwal per tim tanpa label divisi.
8. Buat `InvitedSchoolsSeeder` untuk 36 slot sekolah undangan.
9. Tulis Pest feature tests untuk semua alur di atas dan pastikan lolos:
   - `php vendor/bin/pint --test`
   - `php vendor/bin/phpstan analyse --no-progress`
   - `php vendor/bin/pest`
