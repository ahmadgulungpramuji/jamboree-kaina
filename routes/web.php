<?php

declare(strict_types=1);

use App\Exports\RegistrationsExport;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Public\DocumentDownloadController;
use App\Http\Controllers\Public\InvitationController;
use App\Http\Controllers\Public\InvoiceDownloadController;
use App\Http\Controllers\Public\RosterDownloadController;
use App\Http\Controllers\Public\TournamentScheduleController;
use App\Livewire\Portal\Dashboard;
use App\Models\Tournament;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;

Route::get('/', function () {
    return view('public.home');
})->name('home');

Route::get('/jadwal-klasemen', [TournamentScheduleController::class, 'index'])->name('schedule.index');

Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::get('/undangan/{token}', [InvitationController::class, 'show'])->middleware('throttle:30,1')->name('invitations.show');
Route::get('/undangan/{token}/pdf', [InvitationController::class, 'downloadPdf'])->middleware('throttle:20,1')->name('invitations.pdf');

Route::middleware(['auth', 'throttle:60,1'])->group(function () {
    Route::get('/portal', Dashboard::class)->name('portal.dashboard');
    Route::get('/dokumen/{document}', [DocumentDownloadController::class, 'download'])->name('documents.download');
    Route::get('/invoice/{invoice}/pdf', [InvoiceDownloadController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::get('/tim/{team}/roster-pdf', [RosterDownloadController::class, 'downloadPdf'])->name('teams.roster_pdf');

    // Admin Excel Export Route
    Route::get('/admin/export/registrations/{tournament}', function (Tournament $tournament) {
        if (! auth()->user()?->hasAnyRole(['super_admin', 'committee'])) {
            abort(403);
        }

        return Excel::download(
            new RegistrationsExport($tournament->id),
            sprintf('Rekap-Peserta-%s-%s.xlsx', $tournament->slug, date('Ymd'))
        );
    })->name('admin.export.registrations');
});
