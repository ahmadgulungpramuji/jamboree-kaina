<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Filament\Resources\InvitationResource;
use App\Filament\Resources\InvitationResource\Pages\CreateInvitation;
use App\Models\Invitation;
use App\Models\School;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Cache::flush();

    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::SUPER_ADMIN->value);
    $this->actingAs($this->admin, 'admin');
});

function fakeKemendikbudSchoolsApi(): void
{
    Http::fake([
        'https://sekolah.devapi.id/sekolah*' => Http::response([
            'success' => true,
            'data' => [
                [
                    'npsn' => '20215977',
                    'nama' => 'SMA NEGERI 1 INDRAMAYU',
                    'bentukPendidikan' => 'SMA',
                    'statusSatuanPendidikan' => 'NEGERI',
                    'alamat' => [
                        'jalan' => 'Jl. Soekarno Hatta No. 1',
                        'nama_desa' => 'PEKANDANGAN',
                        'nama_kecamatan' => 'INDRAMAYU',
                        'nama_kabupaten' => 'KAB. INDRAMAYU',
                        'nama_provinsi' => 'JAWA BARAT',
                        'kode_wilayah' => 321215,
                    ],
                ],
                [
                    'npsn' => '20200001',
                    'nama' => 'SMAN 9 Bandung',
                    'bentukPendidikan' => 'SMA',
                    'statusSatuanPendidikan' => 'NEGERI',
                    'alamat' => [
                        'jalan' => 'Jl. Suparmin',
                        'nama_kecamatan' => 'CICENDO',
                        'nama_kabupaten' => 'KOTA BANDUNG',
                        'nama_provinsi' => 'JAWA BARAT',
                        'kode_wilayah' => 327301,
                    ],
                ],
            ],
        ], 200),
    ]);
}

test('invitation school search merges local schools with Kemendikbud api results and dedupes by npsn', function () {
    fakeKemendikbudSchoolsApi();

    $localSchool = School::factory()->create([
        'name' => 'SMAN 9 Bandung',
        'npsn' => '20200001',
        'city' => 'Kota Bandung',
        'level_flags' => ['sma'],
    ]);

    $page = Livewire::test(CreateInvitation::class);
    $select = $page->instance()->getSchema('form')->getComponent('school_id');

    $results = $select->getSearchResults('SMAN');

    expect($results)->toHaveKey((string) $localSchool->id)
        ->and($results)->toHaveKey('npsn:20215977')
        ->and($results)->not->toHaveKey('npsn:20200001');
});

test('invitation school search passes jenjang filter to kemendikbud api', function () {
    fakeKemendikbudSchoolsApi();

    $page = Livewire::test(CreateInvitation::class)
        ->fillForm(['school_jenis_filter' => 'SMA']);

    $select = $page->instance()->getSchema('form')->getComponent('school_id');
    $results = $select->getSearchResults('SMAN 1 Indramayu');

    expect($results)->toHaveKey('npsn:20215977');

    Http::assertSent(function ($request): bool {
        return str_contains($request->url(), 'sekolah.devapi.id')
            && ($request->data()['bentuk_pendidikan'] ?? null) === 'SMA';
    });
});

test('creating invitation from api-only school creates local school record first', function () {
    fakeKemendikbudSchoolsApi();

    $tournament = Tournament::factory()->create();

    Livewire::test(CreateInvitation::class)
        ->fillForm([
            'tournament_id' => $tournament->id,
            'school_id' => 'npsn:20215977',
            'letter_number' => '001/BJKI-IND/XI/2026',
        ])
        ->call('create')
        ->assertHasNoErrors();

    $school = School::query()->where('npsn', '20215977')->firstOrFail();

    expect($school->name)->toBe('SMA NEGERI 1 INDRAMAYU')
        ->and($school->city)->toBe('Kabupaten Indramayu')
        ->and($school->regency_code)->toBe('32.12')
        ->and($school->province)->toBe('Jawa Barat')
        ->and($school->region_group)->toBe('Wilayah III Cirebon')
        ->and($school->level_flags)->toBe(['sma']);

    expect(Invitation::query()
        ->where('tournament_id', $tournament->id)
        ->where('school_id', $school->id)
        ->exists())->toBeTrue();
});

test('creating invitation for school that already has one redirects to existing invitation', function () {
    $tournament = Tournament::factory()->create();
    $school = School::factory()->create(['name' => 'SMAN 9 Bandung', 'city' => 'Kota Bandung']);
    $existing = Invitation::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
    ]);

    Livewire::test(CreateInvitation::class)
        ->fillForm([
            'tournament_id' => $tournament->id,
            'school_id' => $school->id,
            'letter_number' => '002/BJKI-IND/XI/2026',
        ])
        ->call('create')
        ->assertRedirect(InvitationResource::getUrl('edit', ['record' => $existing]));

    expect(Invitation::query()->where('school_id', $school->id)->count())->toBe(1);
});

test('invitation create page is accessible for admin', function () {
    $this->get(CreateInvitation::getUrl())->assertSuccessful();
});
