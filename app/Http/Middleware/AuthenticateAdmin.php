<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate as BaseAuthenticate;
use Filament\Models\Contracts\FilamentUser;

class AuthenticateAdmin extends BaseAuthenticate
{
    /**
     * Reject unauthenticated or unauthorized direct access to admin dashboard/resources with 403.
     *
     * @param  array<string>  $guards
     */
    protected function authenticate($request, array $guards): void
    {
        $guard = Filament::auth();

        if (! $guard->check()) {
            abort(403, 'Akses ditolak. Silakan masuk melalui Panel Admin terlebih dahulu.');
        }

        $this->auth->shouldUse(Filament::getAuthGuard());

        $user = $guard->user();
        $panel = Filament::getCurrentOrDefaultPanel();

        $allowed = $user instanceof FilamentUser
            ? $user->canAccessPanel($panel)
            : config('app.env') === 'local';

        if (! $allowed) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk panitia dan admin.');
        }
    }
}
