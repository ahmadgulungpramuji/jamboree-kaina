<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\GenerateInvoice;
use App\Actions\RegenerateInvoice;
use App\Actions\VerifyDocument;
use App\Actions\VerifyPayment;
use App\Actions\VerifyTeam;
use App\Enums\DocumentType;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStage;
use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Filament\Resources\TeamVerificationResource;
use App\Livewire\Portal\Dashboard;
use App\Models\Category;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Player;
use App\Models\Registration;
use App\Models\School;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Services\EligibilityChecker;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ServicePackageSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(ServicePackageSeeder::class);
    Storage::fake('private');
});

test('generate invoice snapshots team pricing and creates invoice items', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $cat1 = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'fee' => 1500000,
    ]);
    $cat2 = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRI,
        'fee' => 1500000,
    ]);

    $account = PaymentAccount::factory()->create(['tournament_id' => $tournament->id, 'is_active' => true]);

    $registration = Registration::factory()->create(['tournament_id' => $tournament->id]);
    Team::factory()->create(['registration_id' => $registration->id, 'category_id' => $cat1->id]);
    Team::factory()->create(['registration_id' => $registration->id, 'category_id' => $cat2->id]);

    $generator = app(GenerateInvoice::class);
    $invoice = $generator->execute($registration, $account->id);

    expect($invoice->status)->toBe(InvoiceStatus::UNPAID)
        ->and($invoice->subtotal)->toBe(3000000)
        ->and($invoice->final_amount)->toBe(3000000)
        ->and($invoice->items)->toHaveCount(2)
        ->and($invoice->payment_account_id)->toBe($account->id);
});

test('regenerate invoice cancels old invoice and creates a new one with audit log', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $committee = User::factory()->create();
    $committee->assignRole(UserRole::COMMITTEE->value);

    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $cat = Category::factory()->create(['tournament_id' => $tournament->id, 'fee' => 1500000]);
    $registration = Registration::factory()->create(['tournament_id' => $tournament->id]);
    Team::factory()->create(['registration_id' => $registration->id, 'category_id' => $cat->id]);

    $generator = app(GenerateInvoice::class);
    $oldInvoice = $generator->execute($registration);

    $regenerator = app(RegenerateInvoice::class);

    // Committee cannot regenerate
    expect(fn () => $regenerator->execute($oldInvoice, $committee, 'Penyesuaian biaya'))
        ->toThrow(ValidationException::class);

    // Super Admin can regenerate
    $newInvoice = $regenerator->execute($oldInvoice, $superAdmin, 'Penyesuaian kuota tim');

    $oldInvoice->refresh();
    expect($oldInvoice->status)->toBe(InvoiceStatus::CANCELLED)
        ->and($newInvoice->id)->not->toBe($oldInvoice->id)
        ->and($newInvoice->status)->toBe(InvoiceStatus::UNPAID);
});

test('verify payment action updates paid amount and status to paid when full', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $invoice = Invoice::factory()->create([
        'subtotal' => 2000000,
        'final_amount' => 2000000,
        'paid_amount' => 0,
        'status' => InvoiceStatus::UNPAID,
    ]);

    $payment = Payment::factory()->create([
        'invoice_id' => $invoice->id,
        'amount' => 2000000,
        'status' => PaymentStatus::PENDING,
    ]);

    $verifier = app(VerifyPayment::class);
    $verifier->execute($payment, $admin);

    $invoice->refresh();
    expect($payment->status)->toBe(PaymentStatus::VERIFIED)
        ->and($payment->verified_by)->toBe($admin->id)
        ->and($invoice->paid_amount)->toBe(2000000)
        ->and($invoice->status)->toBe(InvoiceStatus::PAID);
});

test('eligibility checker identifies age limits and missing mandatory documents', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'min_players' => 2,
        'max_players' => 12,
        'min_birth_date' => Carbon::parse('2009-01-01'),
        'max_birth_date' => Carbon::parse('2011-12-31'),
    ]);

    $team = Team::factory()->create(['category_id' => $category->id]);

    // Player with invalid age (born in 2006) and missing documents
    $player = Player::factory()->create([
        'team_id' => $team->id,
        'jersey_number' => 10,
        'birth_date' => '2006-05-15',
    ]);

    $checker = app(EligibilityChecker::class);
    $result = $checker->check($team);

    expect($result['is_eligible'])->toBeFalse()
        ->and($result['violations'])->not->toBeEmpty()
        ->and($result['warnings'])->not->toBeEmpty();
});

test('verify team approves roster only when LOI confirmed, player documents approved, and invoice paid', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::COMMITTEE->value);

    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'min_players' => 1,
        'max_players' => 12,
    ]);
    $registration = Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'status' => RegistrationStatus::LOI_SUBMITTED,
    ]);
    $team = Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $category->id,
        'status' => TeamStatus::ROSTER_SUBMITTED,
        'needs_review' => true,
        'review_reason' => 'Perlu pengecekan KK',
    ]);
    $player = Player::factory()->create([
        'team_id' => $team->id,
        'jersey_number' => 7,
    ]);

    $birthCert = Document::factory()->create([
        'documentable_type' => Player::class,
        'documentable_id' => $player->id,
        'type' => DocumentType::BIRTH_CERT,
        'status' => VerificationStatus::PENDING,
    ]);
    $reportCard = Document::factory()->create([
        'documentable_type' => Player::class,
        'documentable_id' => $player->id,
        'type' => DocumentType::REPORT_CARD,
        'status' => VerificationStatus::PENDING,
    ]);

    $invoice = Invoice::factory()->create([
        'registration_id' => $registration->id,
        'status' => InvoiceStatus::PARTIALLY_PAID,
    ]);

    $action = app(VerifyTeam::class);

    // Gagal karena LOI belum confirmed, berkas masih pending, dan invoice belum lunas
    expect(fn () => $action->approve($team, $admin))
        ->toThrow(ValidationException::class);

    // Konfirmasi LOI & setujui berkas, namun invoice masih partially_paid -> tetap gagal
    $registration->update(['status' => RegistrationStatus::CONFIRMED]);
    $birthCert->update(['status' => VerificationStatus::APPROVED]);
    $reportCard->update(['status' => VerificationStatus::APPROVED]);

    expect(RegistrationStage::fromRegistration($registration->fresh(['teams.players.documents', 'teams.category', 'latestInvoice'])))
        ->toBe(RegistrationStage::AWAITING_PAYMENT);

    expect(fn () => $action->approve($team->fresh(), $admin))
        ->toThrow(ValidationException::class);

    // Lunasi invoice -> tahap siap verifikasi final, lalu approve berhasil
    $invoice->update(['status' => InvoiceStatus::PAID]);

    expect(RegistrationStage::fromRegistration($registration->fresh(['teams.players.documents', 'teams.category', 'latestInvoice'])))
        ->toBe(RegistrationStage::READY_FOR_VERIFICATION);

    $approvedTeam = $action->approve($team->fresh(), $admin);

    expect($approvedTeam->status)->toBe(TeamStatus::VERIFIED)
        ->and($approvedTeam->needs_review)->toBeFalse()
        ->and($approvedTeam->review_reason)->toBeNull()
        ->and($approvedTeam->verified_by)->toBe($admin->id)
        ->and(RegistrationStage::fromRegistration($registration->fresh(['teams.players.documents', 'teams.category', 'latestInvoice'])))
        ->toBe(RegistrationStage::VERIFIED);
});

test('soft deleting a registration also soft deletes its teams and restores them together', function () {
    $registration = Registration::factory()->create();
    $team = Team::factory()->create(['registration_id' => $registration->id]);

    $registration->delete();

    expect($registration->trashed())->toBeTrue()
        ->and(Team::withTrashed()->find($team->id)?->trashed())->toBeTrue();

    $registration->restore();

    expect($registration->fresh()?->trashed())->toBeFalse()
        ->and(Team::find($team->id))->not->toBeNull();
});

test('verification queue tolerates a team whose registration was deleted', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::COMMITTEE->value);

    $registration = Registration::factory()->create();
    $team = Team::factory()->create(['registration_id' => $registration->id]);

    // Simulate a legacy orphan team left behind by an earlier soft delete.
    DB::table('registrations')->where('id', $registration->id)->update(['deleted_at' => now()]);

    $unmet = app(VerifyTeam::class)->unmetRequirements($team->fresh());

    expect($unmet)->toContain('Data pendaftaran sekolah tim ini tidak ditemukan atau sudah dihapus.')
        ->and(app(EligibilityChecker::class)->check($team->fresh())['violations'])->not->toBeEmpty();

    $this->actingAs($admin, 'admin');

    $this->get(TeamVerificationResource::getUrl('index'))->assertSuccessful();
});

test('verify document updates status and note', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::COMMITTEE->value);

    $document = Document::factory()->create([
        'status' => VerificationStatus::PENDING,
    ]);

    $action = app(VerifyDocument::class);
    $action->execute($document, $admin, VerificationStatus::REJECTED, 'Foto tidak jelas');

    expect($document->status)->toBe(VerificationStatus::REJECTED)
        ->and($document->review_note)->toBe('Foto tidak jelas')
        ->and($document->reviewed_by)->toBe($admin->id);
});

test('user can download invoice and roster pdf', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $registration = Registration::factory()->create([
        'school_id' => $school->id,
        'tournament_id' => $tournament->id,
        'status' => RegistrationStatus::LOI_SUBMITTED,
    ]);

    $team = Team::factory()->create([
        'registration_id' => $registration->id,
        'status' => TeamStatus::ROSTER_SUBMITTED,
    ]);

    Document::factory()->create([
        'documentable_type' => Team::class,
        'documentable_id' => $team->id,
    ]);

    $invoice = Invoice::factory()->create([
        'registration_id' => $registration->id,
    ]);

    $team = Team::factory()->create([
        'registration_id' => $registration->id,
    ]);

    // Download Invoice PDF
    $resInvoice = $this->actingAs($user)->get(route('invoices.pdf', $invoice));
    $resInvoice->assertSuccessful();
    $resInvoice->assertHeader('content-type', 'application/pdf');

    // Download Roster PDF
    $resRoster = $this->actingAs($user)->get(route('teams.roster_pdf', $team));
    $resRoster->assertSuccessful();
    $resRoster->assertHeader('content-type', 'application/pdf');
});

test('admin can export registrations excel spreadsheet', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::COMMITTEE->value);

    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    Registration::factory()->count(3)->create(['tournament_id' => $tournament->id]);

    $response = $this->actingAs($admin, 'admin')->get(route('admin.export.registrations', $tournament));

    $response->assertSuccessful();
    expect($response->headers->get('content-disposition'))->toContain('.xlsx');
});

test('registrant can upload payment proof through livewire portal', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $registration = Registration::factory()->create([
        'school_id' => $school->id,
        'tournament_id' => $tournament->id,
        'status' => RegistrationStatus::LOI_SUBMITTED,
    ]);

    $team = Team::factory()->create([
        'registration_id' => $registration->id,
        'status' => TeamStatus::ROSTER_SUBMITTED,
    ]);

    Document::factory()->create([
        'documentable_type' => Team::class,
        'documentable_id' => $team->id,
    ]);

    $invoice = Invoice::factory()->create([
        'registration_id' => $registration->id,
        'final_amount' => 1500000,
        'status' => InvoiceStatus::UNPAID,
    ]);

    $file = UploadedFile::fake()->create('bukti_transfer.jpg', 300, 'image/jpeg');

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('activeTab', 'summary')
        ->set('payment_amount', 1500000)
        ->set('payment_sender_bank', 'BCA')
        ->set('payment_sender_name', 'Budi Santoso')
        ->set('payment_reference', 'TRX123456')
        ->set('paymentProof', $file)
        ->call('uploadPaymentProofAction')
        ->assertHasNoErrors()
        ->assertSee('Bukti transfer berhasil diunggah');

    expect(Payment::where('invoice_id', $invoice->id)->where('amount', 1500000)->exists())->toBeTrue();
});
