<?php

declare(strict_types=1);

use App\Exports\RegistrationsExport;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Portal\ApiLookupController;
use App\Http\Controllers\Public\DocumentDownloadController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InvitationController;
use App\Http\Controllers\Public\InvoiceDownloadController;
use App\Http\Controllers\Public\LoiDownloadController;
use App\Http\Controllers\Public\RosterDownloadController;
use App\Http\Controllers\Public\TournamentScheduleController;
use App\Http\Middleware\EnsureRegistrant;
use App\Livewire\Portal\Dashboard;
use App\Livewire\Portal\TeamBrackets;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;

Route::get('/', HomeController::class)->name('home');

Route::get('/jadwal-klasemen', [TournamentScheduleController::class, 'index'])->name('schedule.index');

Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::get('/undangan/{token}', [InvitationController::class, 'show'])->middleware('throttle:30,1')->name('invitations.show');
Route::get('/undangan/{token}/pdf', [InvitationController::class, 'downloadPdf'])->middleware('throttle:20,1')->name('invitations.pdf');

Route::middleware(['auth:web', EnsureRegistrant::class, 'throttle:30,1'])->group(function () {
    Route::get('/undangan/{token}/mulai', [InvitationController::class, 'start'])->name('invitations.start');
    Route::post('/undangan/{token}/klaim', [InvitationController::class, 'claim'])->name('invitations.claim');
});

Route::get('/portal', Dashboard::class)
    ->middleware([EnsureRegistrant::class, 'throttle:60,1'])
    ->name('portal.dashboard');

Route::get('/portal/bagan', TeamBrackets::class)
    ->middleware([EnsureRegistrant::class, 'throttle:60,1'])
    ->name('portal.brackets');

Route::middleware([EnsureRegistrant::class, 'throttle:120,1'])->prefix('portal/lookup')->name('portal.lookup.')->group(function () {
    Route::get('/sekolah', [ApiLookupController::class, 'schools'])->name('schools');
    Route::get('/wilayah/provinsi', [ApiLookupController::class, 'provinces'])->name('provinces');
    Route::get('/wilayah/kabupaten', [ApiLookupController::class, 'regencies'])->name('regencies');
    Route::get('/wilayah/kecamatan', [ApiLookupController::class, 'districts'])->name('districts');
    Route::get('/wilayah/kelurahan', [ApiLookupController::class, 'villages'])->name('villages');
});

Route::middleware(['auth:admin,web', 'throttle:60,1'])->group(function () {
    Route::get('/dokumen/{document}', [DocumentDownloadController::class, 'download'])->name('documents.download');
    Route::get('/dokumen/{document}/preview', [DocumentDownloadController::class, 'preview'])->name('documents.preview');
    Route::get('/invoice/{invoice}/pdf', [InvoiceDownloadController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::get('/pendaftaran/{registration}/loi-pdf', [LoiDownloadController::class, 'downloadPdf'])->name('registrations.loi_pdf');
    Route::get('/tim/{team}/roster-pdf', [RosterDownloadController::class, 'downloadPdf'])->name('teams.roster_pdf');
});

// Admin Excel Export Route
$adminPath = trim((string) config('app.admin.path', 'admin-jambore'), '/');
Route::get('/'.$adminPath.'/export/registrations/{tournament}', function (Tournament $tournament) {
    $user = auth('admin')->user();

    if (! $user instanceof User || ! $user->isAdmin()) {
        abort(403, 'Akses ditolak. Halaman ini khusus untuk panitia dan admin.');
    }

    return Excel::download(
        new RegistrationsExport($tournament->id),
        sprintf('Rekap-Peserta-%s-%s.xlsx', $tournament->slug, date('Ymd'))
    );
})->middleware('throttle:60,1')->name('admin.export.registrations');
