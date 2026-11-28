<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DocumentTemplate;
use Illuminate\Database\Seeder;

class DocumentTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            [
                'key' => 'invitation_letter',
                'title' => 'Surat Undangan Jalur Prestasi',
                'body' => "Nomor : {{nomor_surat}}/BJKI-IND/XI/2026\nLampiran : 1 (Satu) Berkas\nHal : Undangan Kehormatan Jalur Prestasi – Basketball Jamboree Kaina Indonesia 2027\n\nKepada Yth.\nKepala Sekolah {{nama_sekolah}}\ndi Tempat\n\nDengan hormat,\nDalam rangka mempererat silaturahmi pembinaan bola basket pelajar lintas provinsi serta menghadirkan atmosfer kompetisi usia dini dan pelajar yang berkualitas di Indonesia, kami dari Basket Bersaudara Kaina Indonesia mengundang {{nama_sekolah}} untuk berpartisipasi pada kejuaraan Basketball Jamboree Kaina Indonesia 2027 yang akan diselenggarakan pada 24–30 Januari 2027 di GOR Darma Ayu, Kabupaten Indramayu, Jawa Barat.\n\nKonfirmasi Letter of Intent (LOI) diharapkan paling lambat tanggal {{tenggat_loi}}.",
                'signer_name' => 'Ketua Panitia Pelaksana',
                'signer_title' => 'Ketua Panitia Pelaksana',
                'is_active' => true,
            ],
            [
                'key' => 'loi_letter',
                'title' => 'Formulir Konfirmasi Keikutsertaan (Letter of Intent)',
                'body' => 'Dengan ini kami dari {{nama_sekolah}} menyatakan bersedia berpartisipasi pada ajang Basketball Jamboree Kaina Indonesia 2027 dan akan melengkapi berkas pendaftaran serta susunan pemain (roster) sesuai batas waktu yang telah ditetapkan panitia.',
                'signer_name' => 'Kepala Sekolah / Manajer Tim',
                'signer_title' => 'Kepala Sekolah',
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            DocumentTemplate::query()->updateOrCreate(
                ['key' => $template['key']],
                $template
            );
        }
    }
}
