<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\UploadPrivateDocument;
use App\Enums\DocumentType;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Livewire\Portal\Dashboard;
use App\Models\Category;
use App\Models\Document;
use App\Models\Player;
use App\Models\Registration;
use App\Models\School;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Services\DocumentZipService;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use ZipArchive;

function pdfBytes(): string
{
    return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF";
}

function jpgBytes(): string
{
    return "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xDB\x00\x43\x00".str_repeat("\x08", 64)."\xFF\xD9";
}

/**
 * @param  array<string, string>  $files  entry name => contents
 */
function makeZipFile(array $files): string
{
    $path = tempnam(sys_get_temp_dir(), 'pandtest_').'.zip';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    foreach ($files as $name => $contents) {
        $zip->addFromString($name, $contents);
    }

    $zip->close();

    return $path;
}

function zipUploadedFile(string $zipPath): UploadedFile
{
    return fakeContentsFile('berkas.zip', (string) file_get_contents($zipPath));
}

function fakeContentsFile(string $name, string $contents): UploadedFile
{
    return File::createWithContent($name, $contents);
}

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Storage::fake('private');

    $this->school = School::factory()->create(['name' => 'SMA Berkas Test']);
    $this->tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $this->category = Category::factory()->create([
        'tournament_id' => $this->tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'min_players' => 2,
        'max_players' => 12,
    ]);

    $this->registration = Registration::factory()->create([
        'tournament_id' => $this->tournament->id,
        'school_id' => $this->school->id,
        'status' => RegistrationStatus::LOI_SUBMITTED,
    ]);

    $this->team = Team::factory()->create([
        'registration_id' => $this->registration->id,
        'category_id' => $this->category->id,
        'status' => TeamStatus::DRAFT,
    ]);

    $this->playerA = Player::factory()->create([
        'team_id' => $this->team->id,
        'jersey_number' => 7,
        'nisn' => '0012345678',
    ]);
    $this->playerB = Player::factory()->create([
        'team_id' => $this->team->id,
        'jersey_number' => 8,
        'nisn' => '0012345679',
    ]);

    $this->user = User::factory()->create(['school_id' => $this->school->id]);
    $this->user->assignRole(UserRole::REGISTRANT->value);
});

test('zip inspector suggests player and type from NISN filename and ignores junk entries', function () {
    $zipPath = makeZipFile([
        '0012345678_akta.pdf' => pdfBytes(),
        'folder/0012345679_kk.jpg' => jpgBytes(),
        '__MACOSX/._0012345678_akta.pdf' => 'junk',
        '.DS_Store' => 'junk',
        '../../evil_rapor.pdf' => pdfBytes(),
    ]);

    $entries = app(DocumentZipService::class)->inspect($zipPath, [
        ['id' => $this->playerA->id, 'nisn' => '0012345678'],
        ['id' => $this->playerB->id, 'nisn' => '0012345679'],
    ]);

    unlink($zipPath);

    expect($entries)->toHaveCount(3)
        ->and($entries[0]['player_id'])->toBe($this->playerA->id)
        ->and($entries[0]['type'])->toBe('birth_cert')
        ->and($entries[0]['error'])->toBeNull()
        ->and($entries[1]['player_id'])->toBe($this->playerB->id)
        ->and($entries[1]['type'])->toBe('family_card')
        ->and($entries[2]['name'])->toBe('evil_rapor.pdf')
        ->and($entries[2]['type'])->toBe('report_card')
        ->and($entries[2]['player_id'])->toBeNull();
});

test('zip inspector rejects non-zip files and archives over the entry limit', function () {
    $notZip = tempnam(sys_get_temp_dir(), 'pandtest_');
    file_put_contents($notZip, 'ini bukan zip');

    expect(fn () => app(DocumentZipService::class)->inspect($notZip, []))
        ->toThrow(ValidationException::class);
    unlink($notZip);

    $files = [];
    for ($i = 1; $i <= 101; $i++) {
        $files["berkas_{$i}.pdf"] = pdfBytes();
    }
    $zipPath = makeZipFile($files);

    expect(fn () => app(DocumentZipService::class)->inspect($zipPath, []))
        ->toThrow(ValidationException::class);
    unlink($zipPath);
});

test('zip inspector flags entries larger than the per-file limit', function () {
    $zipPath = makeZipFile([
        '0012345678_akta.pdf' => str_repeat('a', 6 * 1024 * 1024),
    ]);

    $entries = app(DocumentZipService::class)->inspect($zipPath, [
        ['id' => $this->playerA->id, 'nisn' => '0012345678'],
    ]);
    unlink($zipPath);

    expect($entries[0]['error'])->not->toBeNull();
});

test('document limits are capped at 25 MB zip and 5 MB per file by default', function () {
    expect((int) config('documents.max_zip_kb'))->toBe(25_600)
        ->and((int) config('documents.max_file_kb'))->toBe(5_120)
        ->and(DocumentType::REPORT_CARD->isPdfOnly())->toBeTrue()
        ->and(DocumentType::LOI_SIGNED->isPdfOnly())->toBeTrue()
        ->and(DocumentType::BIRTH_CERT->isPdfOnly())->toBeFalse()
        ->and(DocumentType::FAMILY_CARD->schoolLevelCoversPlayers())->toBeTrue();
});

test('per-player slot upload stores the document privately', function () {
    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->set("slotFiles.{$this->playerA->id}.birth_cert", fakeContentsFile('akta.pdf', pdfBytes()))
        ->assertHasNoErrors();

    $doc = Document::query()
        ->where('documentable_type', Player::class)
        ->where('documentable_id', $this->playerA->id)
        ->where('type', DocumentType::BIRTH_CERT->value)
        ->first();

    expect($doc)->not->toBeNull()
        ->and($doc->disk)->toBe('private')
        ->and($doc->status)->toBe(VerificationStatus::PENDING)
        ->and(Storage::disk('private')->exists($doc->path))->toBeTrue();
});

test('pdf-only slot rejects image uploads', function () {
    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->set("slotFiles.{$this->playerA->id}.report_card", fakeContentsFile('rapor.jpg', jpgBytes()));

    expect(Document::query()->where('documentable_id', $this->playerA->id)
        ->where('type', DocumentType::REPORT_CARD->value)->count())->toBe(0);
});

test('approved document cannot be replaced through a slot upload', function () {
    $existing = app(UploadPrivateDocument::class)->execute(
        $this->playerA,
        fakeContentsFile('akta_lama.pdf', pdfBytes()),
        DocumentType::BIRTH_CERT,
    );
    $existing->forceFill(['status' => VerificationStatus::APPROVED])->save();

    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->set("slotFiles.{$this->playerA->id}.birth_cert", fakeContentsFile('akta_baru.pdf', pdfBytes()));

    $docs = Document::query()->where('documentable_id', $this->playerA->id)
        ->where('type', DocumentType::BIRTH_CERT->value)->get();

    expect($docs)->toHaveCount(1)
        ->and($docs->first()->id)->toBe($existing->id)
        ->and(Storage::disk('private')->exists($existing->path))->toBeTrue();
});

test('school level KK upload is stored at registration level', function () {
    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->set('slotFiles.school.family_card', fakeContentsFile('kk_sekolah.pdf', pdfBytes()))
        ->assertHasNoErrors()
        ->assertSee('Berkas sekolah (satu untuk semua pemain)');

    $doc = Document::query()
        ->where('documentable_type', Registration::class)
        ->where('documentable_id', $this->registration->id)
        ->where('type', DocumentType::FAMILY_CARD->value)
        ->first();

    expect($doc)->not->toBeNull();
});

test('bulk zip import maps by NISN and stores all documents', function () {
    $zipPath = makeZipFile([
        '0012345678_akta.pdf' => pdfBytes(),
        '0012345678_rapor.pdf' => pdfBytes(),
        '0012345679_ktm.jpg' => jpgBytes(),
    ]);

    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->set('zipFile', zipUploadedFile($zipPath))
        ->assertSet('zipMappings.0.type', 'birth_cert')
        ->assertSet('zipMappings.0.player_id', (string) $this->playerA->id)
        ->assertSet('zipMappings.1.type', 'report_card')
        ->assertSet('zipMappings.2.type', 'student_card')
        ->call('confirmZipImport')
        ->assertHasNoErrors()
        ->assertSet('zipEntries', []);

    unlink($zipPath);

    $docsA = Document::query()->where('documentable_id', $this->playerA->id)->orderBy('type')->get();
    $docB = Document::query()->where('documentable_id', $this->playerB->id)->first();

    expect($docsA)->toHaveCount(2)
        ->and($docB)->not->toBeNull()
        ->and($docB->type)->toBe(DocumentType::STUDENT_CARD)
        ->and(Storage::disk('private')->exists($docB->path))->toBeTrue();
});

test('bulk zip import skips pending, replaces rejected, and never touches approved', function () {
    $uploader = app(UploadPrivateDocument::class);

    $pendingAkta = $uploader->execute($this->playerA, fakeContentsFile('akta_pending.pdf', pdfBytes()), DocumentType::BIRTH_CERT);

    $rejectedRapor = $uploader->execute($this->playerA, fakeContentsFile('rapor_ditolak.pdf', pdfBytes()), DocumentType::REPORT_CARD);
    $rejectedRapor->forceFill(['status' => VerificationStatus::REJECTED, 'review_note' => 'Buram'])->save();

    $approvedKtm = $uploader->execute($this->playerA, fakeContentsFile('ktm_disetujui.jpg', jpgBytes()), DocumentType::STUDENT_CARD);
    $approvedKtm->forceFill(['status' => VerificationStatus::APPROVED])->save();

    $zipPath = makeZipFile([
        '0012345678_akta.pdf' => pdfBytes(),
        '0012345678_rapor.pdf' => pdfBytes(),
        '0012345678_ktm.jpg' => jpgBytes(),
    ]);

    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->set('zipFile', zipUploadedFile($zipPath))
        ->call('confirmZipImport')
        ->assertHasNoErrors();

    unlink($zipPath);

    $aktaDocs = Document::query()->where('documentable_id', $this->playerA->id)
        ->where('type', DocumentType::BIRTH_CERT->value)->get();
    $raporDocs = Document::query()->where('documentable_id', $this->playerA->id)
        ->where('type', DocumentType::REPORT_CARD->value)->get();
    $ktmDocs = Document::query()->where('documentable_id', $this->playerA->id)
        ->where('type', DocumentType::STUDENT_CARD->value)->get();

    expect($aktaDocs)->toHaveCount(1)
        ->and($aktaDocs->first()->id)->toBe($pendingAkta->id)
        ->and($raporDocs)->toHaveCount(1)
        ->and($raporDocs->first()->id)->not->toBe($rejectedRapor->id)
        ->and(Storage::disk('private')->exists($rejectedRapor->path))->toBeFalse()
        ->and($ktmDocs)->toHaveCount(1)
        ->and($ktmDocs->first()->id)->toBe($approvedKtm->id);
});

test('bulk zip import refuses mapping to a player of another school', function () {
    $otherSchool = School::factory()->create();
    $otherRegistration = Registration::factory()->create(['school_id' => $otherSchool->id, 'tournament_id' => $this->tournament->id]);
    $otherTeam = Team::factory()->create(['registration_id' => $otherRegistration->id, 'category_id' => $this->category->id]);
    $otherPlayer = Player::factory()->create(['team_id' => $otherTeam->id]);

    $zipPath = makeZipFile(['0012345678_akta.pdf' => pdfBytes()]);

    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->set('zipFile', zipUploadedFile($zipPath))
        ->set('zipMappings.0.player_id', (string) $otherPlayer->id)
        ->call('confirmZipImport')
        ->assertHasErrors(['zipFile']);

    unlink($zipPath);

    expect(Document::query()->where('documentable_id', $otherPlayer->id)->count())->toBe(0);
});

test('bulk zip import blocks duplicate slots within one archive', function () {
    $zipPath = makeZipFile([
        '0012345678_akta_a.pdf' => pdfBytes(),
        '0012345678_akta_b.pdf' => pdfBytes(),
    ]);

    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->set('zipFile', zipUploadedFile($zipPath))
        ->call('confirmZipImport')
        ->assertHasErrors(['zipFile']);

    unlink($zipPath);

    expect(Document::query()->where('documentable_id', $this->playerA->id)->count())->toBe(0);
});
