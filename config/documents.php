<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Document Upload Limits (Tahap Berkas Portal)
    |--------------------------------------------------------------------------
    | Batas unggahan berkas keabsahan. ZIP impor massal sengaja dibatasi
    | kecil (25 MB) agar gagal jaringan tidak mengulang terlalu banyak;
    | sekolah dapat mengirim ZIP per kategori bila melebihi batas ini.
    | Semua ukuran dalam kilobyte (KB).
    */

    'max_zip_kb' => (int) env('DOCUMENTS_MAX_ZIP_KB', 25_600),
    'max_file_kb' => (int) env('DOCUMENTS_MAX_FILE_KB', 5_120),
    'max_entries' => (int) env('DOCUMENTS_MAX_ZIP_ENTRIES', 100),
    'max_extracted_kb' => (int) env('DOCUMENTS_MAX_EXTRACTED_KB', 102_400),

    // Tipe berkas pemain yang wajib terpenuhi sebelum Tahap 3 dinyatakan
    // selesai (juga divalidasi saat kunci roster di SubmitRoster).
    'required_player_types' => ['birth_cert', 'report_card'],

    // Tipe berkas level sekolah yang dianggap memenuhi berkas pemain
    // untuk semua pemain (mis. satu KK sekolah untuk seluruh pemain).
    'school_level_covers_players' => ['family_card'],

    // Tipe yang hanya boleh PDF (dokumen multi-halaman / resmi).
    'pdf_only_types' => ['report_card', 'loi_signed'],
];
