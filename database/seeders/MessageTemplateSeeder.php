<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CommunicationChannel;
use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

class MessageTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            [
                'key' => 'wa_coach_initial',
                'channel' => CommunicationChannel::WA,
                'title' => 'WhatsApp: Pelatih Kepala / Pembina Basket',
                'body' => "Salam olahraga Coach {{nama_kontak}}!\n\nKami dari Panitia Basketball Jamboree Kaina Indonesia 2027 bermaksud menyampaikan Undangan Kehormatan Jalur Prestasi (Seeded Team) untuk {{nama_sekolah}}.\n\nTurnamen akan diselenggarakan pada 24–30 Januari 2027 di GOR Darma Ayu, Kabupaten Indramayu, Jawa Barat (Kategori SD/SMP/SMA Putra & Putri).\n\nSurat resmi, rincian pot seeding, dan opsi fasilitas akomodasi kontingen luar daerah dapat diakses langsung pada tautan:\n{{tautan_undangan}}\n\nBatas konfirmasi awal (Letter of Intent) adalah tanggal {{tenggat_loi}}.\n\nTerima kasih, salam hormat!\nPanitia Basketball Jamboree Kaina Indonesia 2027",
            ],
            [
                'key' => 'wa_principal_formal',
                'channel' => CommunicationChannel::WA,
                'title' => 'WhatsApp: Kepala Sekolah / Wakasek Kesiswaan',
                'body' => "Yth. Bapak/Ibu Pimpinan {{nama_sekolah}},\n\nPerkenankan kami dari Panitia Pelaksana Basketball Jamboree Kaina Indonesia 2027 menyampaikan Surat Undangan Resmi Jalur Prestasi bagi tim bola basket sekolah Anda untuk berlaga pada 24–30 Januari 2027 di GOR Darma Ayu Indramayu.\n\nDokumen undangan dan fact sheet resmi dapat dibuka pada tautan:\n{{tautan_undangan}}\n\nKonfirmasi keikutsertaan (Letter of Intent) ditunggu paling lambat {{tenggat_loi}}.\n\nHormat kami,\nBasket Bersaudara Kaina Indonesia",
            ],
            [
                'key' => 'email_invitation',
                'channel' => CommunicationChannel::EMAIL,
                'title' => 'Email: Undangan Resmi Jalur Prestasi',
                'body' => "Kepada Yth. Kepala Sekolah dan Pengurus Basket {{nama_sekolah}},\n\nDengan hormat,\nBersama email ini kami mengundang tim bola basket {{nama_sekolah}} untuk berpartisipasi pada ajang Basketball Jamboree Kaina Indonesia 2027.\n\nUndangan resmi dan rincian keikutsertaan dapat diakses di: {{tautan_undangan}}.\n\nTenggat konfirmasi Letter of Intent (LOI): {{tenggat_loi}}.\n\nSalam hormat,\nPanitia Pelaksana",
            ],
        ];

        foreach ($templates as $tmpl) {
            MessageTemplate::query()->updateOrCreate(
                ['key' => $tmpl['key']],
                $tmpl
            );
        }
    }
}
