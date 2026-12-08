<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Models\User;
use App\Support\RedirectPathGuard;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class WelcomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Filament::auth()->user();

        if ($user instanceof User && ! $user->isAdmin()) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk panitia dan admin.');
        }

        $tournament = Tournament::query()
            ->where('status', TournamentStatus::PUBLISHED)
            ->first()
            ?? Tournament::query()->first();

        $adminUser = ($user instanceof User && $user->isAdmin()) ? $user : null;

        $adminRoleLabel = match (true) {
            $adminUser === null => null,
            $adminUser->hasRole(UserRole::SUPER_ADMIN->value) => 'Super Admin',
            default => 'Panitia',
        };

        return view('admin.welcome', [
            'tournament' => $tournament,
            'adminUser' => $adminUser,
            'adminRoleLabel' => $adminRoleLabel,
            'loginUrl' => route('filament.admin.auth.login'),
            'dashboardUrl' => RedirectPathGuard::adminDashboardUrl(),
            'logoutUrl' => route('filament.admin.auth.logout'),
        ]);
    }
}
