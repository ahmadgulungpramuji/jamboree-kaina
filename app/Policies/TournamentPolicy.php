<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Tournament;
use App\Models\User;

class TournamentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Tournament $tournament): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }

    public function update(User $user, Tournament $tournament): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }

    public function delete(User $user, Tournament $tournament): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }
}
