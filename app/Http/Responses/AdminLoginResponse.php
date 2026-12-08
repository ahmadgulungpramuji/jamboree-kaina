<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Support\RedirectPathGuard;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as Responsable;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class AdminLoginResponse implements Responsable
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $fallback = RedirectPathGuard::adminDashboardUrl();

        return redirect()->to(
            RedirectPathGuard::pullAdminIntendedUrl($request, $fallback)
        );
    }
}
