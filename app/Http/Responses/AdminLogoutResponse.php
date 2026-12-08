<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Support\RedirectPathGuard;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as Responsable;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class AdminLogoutResponse implements Responsable
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        return redirect()->to(RedirectPathGuard::adminUrl());
    }
}
