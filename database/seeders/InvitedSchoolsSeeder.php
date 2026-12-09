<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\InvitationStatus;
use App\Enums\SeedingPot;
use App\Models\Category;
use App\Models\Invitation;
use App\Models\School;
use App\Models\Tournament;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InvitedSchoolsSeeder extends Seeder
{
    /**
     * Seed 38 invited team slots across 6 categories (merged per school into 24 records).
     */
    public function run(): void
    {
        $tournament = Tournament::query()->first();
        if (! $tournament) {
            return;
        }

        $categories = Category::query()
            ->where('tournament_id', $tournament->id)
            ->get();

        $catId = function (EducationLevel $level, Gender $gender) use ($categories): ?int {
            return $categories->first(
                fn (Category $c): bool => $c->level === $level && $c->gender === $gender
            )?->id;
        };

        $smaPutra = $catId(EducationLevel::SMA, Gender::PUTRA);
        $smaPutri = $catId(EducationLevel::SMA, Gender::PUTRI);
        $smpPutra = $catId(EducationLevel::SMP, Gender::PUTRA);
        $smpPutri = $catId(EducationLevel::SMP, Gender::PUTRI);
        $sdPutra = $catId(EducationLevel::SD, Gender::PUTRA);
        $sdPutri = $catId(EducationLevel::SD, Gender::PUTRI);

        $filterCategories = static fn (array $ids): array => array_values(array_filter($ids, static fn (?int $id): bool => $id !== null));

        $invitedSchools = [
            // SMA (9 schools covering 9 Putra + 8 Putri = 17 slots)
            [
                'name' => 'SMAN 9 Kota Bandung',
                'address' => 'Jl. LMU I Suparmin No. 1A, Kel. Pajajaran, Kec. Cicendo, Kota Bandung',
                'city' => 'Kota Bandung',
                'level_flags' => ['sma'],
                'category_ids' => $filterCategories([$smaPutra]),
                'pot' => SeedingPot::POT_1,
            ],
            [
                'name' => 'SMA BPK Penabur Kota Cirebon',
                'address' => 'Jl. Dr. Cipto Mangunkusumo No. 24, Kel. Pekiringan, Kota Cirebon',
                'city' => 'Kota Cirebon',
                'level_flags' => ['sma'],
                'category_ids' => $filterCategories([$smaPutra, $smaPutri]),
                'pot' => SeedingPot::POT_1,
            ],
            [
                'name' => 'SMAN 11 Garut',
                'address' => 'Jalan Siliwangi No 2 Kelurahan Regol (dekat pakuwon) Kecamatan Garut Kota Kabupaten Garut Jawa Barat 44114',
                'city' => 'Kabupaten Garut',
                'level_flags' => ['sma'],
                'category_ids' => $filterCategories([$smaPutra, $smaPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SMAN 1 Sindang Indramayu',
                'address' => 'Jl. MT. Haryono, Kel. Sindang, Kec. Sindang, Kab. Indramayu, Jawa Barat',
                'city' => 'Kabupaten Indramayu',
                'level_flags' => ['sma'],
                'category_ids' => $filterCategories([$smaPutra, $smaPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SMAN 1 Indramayu',
                'address' => 'Jl. Soekarno-Hatta No. 2, Kel. Pekandangan, Kab. Indramayu',
                'city' => 'Kabupaten Indramayu',
                'level_flags' => ['sma'],
                'category_ids' => $filterCategories([$smaPutra, $smaPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SMAN 1 Kota Cirebon',
                'address' => 'Jl. Dr. Wahidin Sudirohusodo No. 81, Kota Cirebon',
                'city' => 'Kota Cirebon',
                'level_flags' => ['sma'],
                'category_ids' => $filterCategories([$smaPutra, $smaPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SMAN 2 Majalengka',
                'address' => 'Jenderal Ahmad Yani No. 2, Kelurahan Majalengka Kulon, Kecamatan Majalengka, Kabupaten Majalengka',
                'city' => 'Kabupaten Majalengka',
                'level_flags' => ['sma'],
                'category_ids' => $filterCategories([$smaPutra, $smaPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SMAN 2 Kuningan',
                'address' => 'Jl. Aruji Kartawinata No. 16, Kelurahan Kuningan, Kabupaten Kuningan',
                'city' => 'Kabupaten Kuningan',
                'level_flags' => ['sma'],
                'category_ids' => $filterCategories([$smaPutra, $smaPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SMAN 1 Kuningan',
                'address' => 'Jl. Siliwangi No. 55, Purwawinangun, Kec. Kuningan, Kabupaten Kuningan, Jawa Barat 45511',
                'city' => 'Kabupaten Kuningan',
                'level_flags' => ['sma'],
                'category_ids' => $filterCategories([$smaPutra, $smaPutri]),
                'pot' => SeedingPot::POT_2,
            ],

            // SMP (8 schools covering 6 Putra + 5 Putri = 11 slots)
            [
                'name' => 'SMPN 5 Kota Bandung',
                'address' => 'Jl. Sumatera No. 40, Kel. Merdeka, Kec. Sumur Bandung, Kota Bandung, Jawa Barat 40113',
                'city' => 'Kota Bandung',
                'level_flags' => ['smp'],
                'category_ids' => $filterCategories([$smpPutra]),
                'pot' => SeedingPot::POT_1,
            ],
            [
                'name' => 'SMPN 2 Kota Bandung',
                'address' => 'Jl. Sumatera No. 42, Kel. Merdeka, Kec. Sumur Bandung, Kota Bandung, Jawa Barat 40113',
                'city' => 'Kota Bandung',
                'level_flags' => ['smp'],
                'category_ids' => $filterCategories([$smpPutri]),
                'pot' => SeedingPot::POT_1,
            ],
            [
                'name' => 'SMPN 1 Kota Cirebon',
                'address' => 'Jl. Siliwangi No.125 Kota Cirebon',
                'city' => 'Kota Cirebon',
                'level_flags' => ['smp'],
                'category_ids' => $filterCategories([$smpPutra, $smpPutri]),
                'pot' => SeedingPot::POT_1,
            ],
            [
                'name' => 'SMPN 4 Garut',
                'address' => 'Jl. Ahmad Yani no 160 Kelurahan Ciwalen Kecamatan Garut Kabupaten Garut Jawa Barat 44116',
                'city' => 'Kabupaten Garut',
                'level_flags' => ['smp'],
                'category_ids' => $filterCategories([$smpPutra]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SMPN 3 Kota Purwakarta',
                'address' => 'Gg. SMP 3, Kel. Nagri Tengah, Kec. Purwakarta, Kab. Purwakarta, Jawa Barat 41114',
                'city' => 'Kabupaten Purwakarta',
                'level_flags' => ['smp'],
                'category_ids' => $filterCategories([$smpPutra]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SMPN 2 Sindang Indramayu',
                'address' => 'Jl. Murahnara No. 5, Desa Penganjang, Kec. Sindang, Kab. Indramayu, Jawa Barat 45221',
                'city' => 'Kabupaten Indramayu',
                'level_flags' => ['smp'],
                'category_ids' => $filterCategories([$smpPutra, $smpPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'Geeta School Cirebon',
                'address' => 'Jl. DR. Sudarsono No. 42, Kelurahan Kesambi, Kecamatan Kesambi, Kota Cirebon, Jawa Barat 45131',
                'city' => 'Kota Cirebon',
                'level_flags' => ['smp'],
                'category_ids' => $filterCategories([$smpPutra, $smpPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SMPN Unggulan Indramayu',
                'address' => 'Jl. Raya Terusan Sindang, Desa Terusan, Kec. Sindang, Kab. Indramayu, Jawa Barat 45224',
                'city' => 'Kabupaten Indramayu',
                'level_flags' => ['smp'],
                'category_ids' => $filterCategories([$smpPutri]),
                'pot' => SeedingPot::POT_2,
            ],

            // SD (7 schools covering 5 Putra + 5 Putri = 10 slots)
            [
                'name' => 'SD Pelita Bangsa Kota Cirebon',
                'address' => 'Komplek Taman Cipto, Jl. Terusan Cipto Blok A1 Kav. 6–7, Kel. Pekiringan, Kec. Kesambi, Kota Cirebon, Jawa Barat 45131',
                'city' => 'Kota Cirebon',
                'level_flags' => ['sd'],
                'category_ids' => $filterCategories([$sdPutra, $sdPutri]),
                'pot' => SeedingPot::POT_1,
            ],
            [
                'name' => 'SD Islam Al-Azhar 3 Kota Cirebon',
                'address' => 'Jl. Kampung Melati No. 7, RT 003/RW 004, Kel. Kesambi, Kec. Kesambi, Kota Cirebon, Jawa Barat 45134',
                'city' => 'Kota Cirebon',
                'level_flags' => ['sd'],
                'category_ids' => $filterCategories([$sdPutra, $sdPutri]),
                'pot' => SeedingPot::POT_1,
            ],
            [
                'name' => 'SDN Kebon Baru 4 Cirebon',
                'address' => 'Jl. Veteran No. 25, Kel. Kebonbaru, Kec. Kejaksan, Kota Cirebon, Jawa Barat 45123',
                'city' => 'Kota Cirebon',
                'level_flags' => ['sd'],
                'category_ids' => $filterCategories([$sdPutra, $sdPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SD Negeri Unggulan Indramayu',
                'address' => 'Jl. Tanjung Pura Kelurahan Kepandean Kecamatan Indramayu Kabupaten Indramayu, Jawa Barat',
                'city' => 'Kabupaten Indramayu',
                'level_flags' => ['sd'],
                'category_ids' => $filterCategories([$sdPutra]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SDIT Al Urwatul Wutsqa',
                'address' => 'Jl. Sempurna No. 32, Desa Terusan, Kec. Sindang, Kab. Indramayu, Jawa Barat 45224',
                'city' => 'Kabupaten Indramayu',
                'level_flags' => ['sd'],
                'category_ids' => $filterCategories([$sdPutra]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'MI PUI Indramayu (MIS PUI Dermayu)',
                'address' => 'Jl. Ismail No. 6, Desa Dermayu, Kec. Sindang, Kab. Indramayu, Jawa Barat 45216',
                'city' => 'Kabupaten Indramayu',
                'level_flags' => ['sd'],
                'category_ids' => $filterCategories([$sdPutri]),
                'pot' => SeedingPot::POT_2,
            ],
            [
                'name' => 'SDN 5 Margadadi',
                'address' => 'Jl. Letjen S Parman No.4 Kelurahan Margadadi Kecamatan Indramayu, Kabupaten Indramayu',
                'city' => 'Kabupaten Indramayu',
                'level_flags' => ['sd'],
                'category_ids' => $filterCategories([$sdPutri]),
                'pot' => SeedingPot::POT_2,
            ],
        ];

        // PIC & WhatsApp from the V2 "Kontak & PIC" sheet. Placeholder "0" values are skipped.
        // Numbers missing a leading zero in the source are normalized to the 08... format.
        $schoolContacts = [
            'SMAN 9 Kota Bandung' => ['contact_name' => 'Neysha', 'phone' => '082295644495'],
            'SMA BPK Penabur Kota Cirebon' => ['contact_name' => 'Coach Henky', 'phone' => '081333717059'],
            'SMAN 11 Garut' => ['contact_name' => 'Coach Robi', 'phone' => '0895359432168'],
            'SMAN 1 Indramayu' => ['contact_name' => 'Coach Fahmi', 'phone' => '085294739092'],
            'SMAN 1 Kota Cirebon' => ['contact_name' => 'Coach Milla', 'phone' => '081316636611'],
            'SMAN 2 Kuningan' => ['contact_name' => 'Coach panjiono', 'phone' => '085793600079'],
            'SMAN 1 Kuningan' => ['contact_name' => 'Coach Habibdzul', 'phone' => '083153939963'],
            'SMPN 1 Kota Cirebon' => ['contact_name' => 'Coach Rahmat', 'phone' => '082116095569'],
            'SMPN 4 Garut' => ['contact_name' => 'Coach Robi', 'phone' => '0895359432168'],
            'SMPN 2 Sindang Indramayu' => ['contact_name' => 'Coach Ibnu', 'phone' => '089663264925'],
            'Geeta School Cirebon' => ['contact_name' => 'Coach iman', 'phone' => '081322306700'],
            'SMPN 3 Kota Purwakarta' => ['contact_name' => 'Coach Akew', 'phone' => '087848071760'],
            'SMPN Unggulan Indramayu' => ['contact_name' => 'Coach Jajat', 'phone' => '0818637206'],
            'SD Negeri Unggulan Indramayu' => ['contact_name' => 'Coach Didin', 'phone' => '0818532955'],
            'SDIT Al Urwatul Wutsqa' => ['contact_name' => 'Coach Herman', 'phone' => '081802350011'],
            'MI PUI Indramayu (MIS PUI Dermayu)' => ['contact_name' => 'Coach Ades', 'phone' => '081912933312'],
            'SDN 5 Margadadi' => ['contact_name' => 'Coach Heni', 'phone' => '081235502239'],
        ];

        foreach ($invitedSchools as $index => $entry) {
            $contact = $schoolContacts[$entry['name']] ?? [];

            $school = School::query()->updateOrCreate(
                ['name' => $entry['name']],
                [
                    'address' => $entry['address'],
                    'city' => $entry['city'],
                    'province' => 'Jawa Barat',
                    'region_group' => 'Jawa Barat',
                    'level_flags' => $entry['level_flags'],
                ] + $contact
            );

            $existing = Invitation::withoutGlobalScopes()
                ->where('tournament_id', $tournament->id)
                ->where('school_id', $school->id)
                ->first();

            Invitation::withoutGlobalScopes()->updateOrCreate(
                [
                    'tournament_id' => $tournament->id,
                    'school_id' => $school->id,
                ],
                [
                    'letter_number' => $existing !== null ? $existing->letter_number : sprintf('%03d/BJKI-UND/XI/2026', $index + 1),
                    'status' => $existing !== null ? $existing->status : InvitationStatus::SENT,
                    'is_seeded' => true,
                    'suggested_pot' => $entry['pot'],
                    'invited_category_ids' => $entry['category_ids'],
                    'second_team_invited' => false,
                    'sent_at' => $existing !== null ? $existing->sent_at : now(),
                    'token' => $existing !== null ? $existing->token : Str::random(64),
                ]
            );
        }
    }
}
