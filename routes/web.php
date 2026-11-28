<?php

declare(strict_types=1);

use App\Livewire\Portal\Dashboard;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('public.home');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/portal', Dashboard::class)->name('portal.dashboard');
});
