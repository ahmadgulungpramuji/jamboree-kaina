<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TournamentMatch;
use App\Models\User;

class TournamentMatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function view(User $user, TournamentMatch $match): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function update(User $user, TournamentMatch $match): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function delete(User $user, TournamentMatch $match): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }
}
