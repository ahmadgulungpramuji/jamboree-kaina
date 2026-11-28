<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Document;
use App\Models\Player;
use App\Models\Registration;
use App\Models\School;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class HardeningAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('private');
    }

    public function test_system_health_check_command_passes(): void
    {
        $this->artisan('jamboree:health-check')
            ->assertExitCode(0)
            ->expectsOutputToContain('Seluruh komponen utama sistem siap beroperasi!');
    }

    public function test_user_cannot_download_document_belonging_to_another_school(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $userA = User::factory()->create(['school_id' => $schoolA->id]);
        $userA->assignRole(UserRole::REGISTRANT->value);

        $tournament = Tournament::factory()->create();
        $category = Category::factory()->create(['tournament_id' => $tournament->id]);

        $regB = Registration::factory()->create([
            'school_id' => $schoolB->id,
            'tournament_id' => $tournament->id,
        ]);
        $teamB = Team::factory()->create([
            'registration_id' => $regB->id,
            'category_id' => $category->id,
        ]);
        $playerB = Player::factory()->create(['team_id' => $teamB->id]);

        $filePath = 'player_documents/nisn_b.pdf';
        Storage::disk('private')->put($filePath, 'fake content');

        $documentB = Document::factory()->create([
            'documentable_type' => Player::class,
            'documentable_id' => $playerB->id,
            'disk' => 'private',
            'path' => $filePath,
            'type' => DocumentType::STUDENT_CARD,
        ]);

        // Attempt by User A (from school A) to download document belonging to school B
        $response = $this->actingAs($userA)->get(route('documents.download', $documentB));

        $response->assertStatus(403);
    }

    public function test_user_can_download_their_own_school_document_and_logs_activity(): void
    {
        $schoolA = School::factory()->create();
        $userA = User::factory()->create(['school_id' => $schoolA->id]);
        $userA->assignRole(UserRole::REGISTRANT->value);

        $tournament = Tournament::factory()->create();
        $category = Category::factory()->create(['tournament_id' => $tournament->id]);

        $regA = Registration::factory()->create([
            'school_id' => $schoolA->id,
            'tournament_id' => $tournament->id,
        ]);
        $teamA = Team::factory()->create([
            'registration_id' => $regA->id,
            'category_id' => $category->id,
        ]);
        $playerA = Player::factory()->create(['team_id' => $teamA->id]);

        $filePath = 'player_documents/nisn_a.pdf';
        Storage::disk('private')->put($filePath, 'sample file content');

        $documentA = Document::factory()->create([
            'documentable_type' => Player::class,
            'documentable_id' => $playerA->id,
            'disk' => 'private',
            'path' => $filePath,
            'original_name' => 'nisn_a.pdf',
            'type' => DocumentType::STUDENT_CARD,
        ]);

        $response = $this->actingAs($userA)->get(route('documents.download', $documentA));

        $response->assertStatus(200);

        // Verify activity log is recorded
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'document_download',
            'subject_type' => Document::class,
            'subject_id' => $documentA->id,
            'causer_id' => $userA->id,
        ]);
    }

    public function test_purge_player_files_command_dry_run_does_not_delete(): void
    {
        $tournament = Tournament::factory()->create([
            'ends_on' => now()->subDays(45), // Ended 45 days ago
        ]);
        $category = Category::factory()->create(['tournament_id' => $tournament->id]);
        $school = School::factory()->create();
        $registration = Registration::factory()->create([
            'school_id' => $school->id,
            'tournament_id' => $tournament->id,
        ]);
        $team = Team::factory()->create([
            'registration_id' => $registration->id,
            'category_id' => $category->id,
        ]);
        $player = Player::factory()->create([
            'team_id' => $team->id,
            'nisn' => '1234567890',
        ]);

        $filePath = 'player_docs/akta_sample.pdf';
        Storage::disk('private')->put($filePath, 'akta content');

        $document = Document::factory()->create([
            'documentable_type' => Player::class,
            'documentable_id' => $player->id,
            'disk' => 'private',
            'path' => $filePath,
            'type' => DocumentType::BIRTH_CERT,
        ]);

        // Dry run
        $this->artisan('jamboree:purge-player-files --dry-run --days=30')
            ->assertExitCode(0)
            ->expectsOutputToContain('SIMULASI BERHASIL');

        // File should still exist on disk
        $this->assertTrue(Storage::disk('private')->exists($filePath));
        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'deleted_at' => null,
            'path' => $filePath,
        ]);
    }

    public function test_purge_player_files_command_purges_files_and_anonymizes_player(): void
    {
        $tournament = Tournament::factory()->create([
            'ends_on' => now()->subDays(60), // Ended 60 days ago
        ]);
        $category = Category::factory()->create(['tournament_id' => $tournament->id]);
        $school = School::factory()->create();
        $registration = Registration::factory()->create([
            'school_id' => $school->id,
            'tournament_id' => $tournament->id,
        ]);
        $team = Team::factory()->create([
            'registration_id' => $registration->id,
            'category_id' => $category->id,
        ]);
        $player = Player::factory()->create([
            'team_id' => $team->id,
            'nisn' => '1234567890',
        ]);

        $filePath = 'player_docs/akta_purge.pdf';
        Storage::disk('private')->put($filePath, 'akta content to be deleted');

        $document = Document::factory()->create([
            'documentable_type' => Player::class,
            'documentable_id' => $player->id,
            'disk' => 'private',
            'path' => $filePath,
            'type' => DocumentType::BIRTH_CERT,
        ]);

        // Real purge with --force
        $this->artisan('jamboree:purge-player-files --force --days=30')
            ->assertExitCode(0)
            ->expectsOutputToContain('PEMBERSIHAN SELESAI');

        // File should be deleted from private disk
        $this->assertFalse(Storage::disk('private')->exists($filePath));

        // Document record soft-deleted and path set to purged
        $this->assertSoftDeleted('documents', [
            'id' => $document->id,
            'path' => 'purged',
        ]);

        // Player NISN should be anonymized
        $player->refresh();
        $this->assertStringContainsString('*', $player->nisn);
        $this->assertNotEquals('1234567890', $player->nisn);

        // Activity log recorded
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'pdp_retention',
            'subject_id' => $document->id,
        ]);
    }
}
