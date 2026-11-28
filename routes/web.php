<?php

declare(strict_types=1);

use App\Http\Controllers\Public\DocumentDownloadController;
use App\Http\Controllers\Public\InvitationController;
use App\Livewire\Portal\Dashboard;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('public.home');
})->name('home');

Route::get('/undangan/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::get('/undangan/{token}/pdf', [InvitationController::class, 'downloadPdf'])->name('invitations.pdf');

Route::middleware(['auth'])->group(function () {
    Route::get('/portal', Dashboard::class)->name('portal.dashboard');
    Route::get('/dokumen/{document}', [DocumentDownloadController::class, 'download'])->name('documents.download');
});
