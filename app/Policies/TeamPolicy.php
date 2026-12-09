<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::SUPER_ADMIN->value,
            UserRole::COMMITTEE->value,
            UserRole::REGISTRANT->value,
        ]);
    }

    public function view(User $user, Team $team): bool
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return true;
        }

        return $user->hasRole(UserRole::REGISTRANT->value)
            && $user->school_id !== null
            && (int) $user->school_id === (int) $team->registration->school_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::SUPER_ADMIN->value,
            UserRole::COMMITTEE->value,
            UserRole::REGISTRANT->value,
        ]);
    }

    public function update(User $user, Team $team): bool
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return true;
        }

        return $user->hasRole(UserRole::REGISTRANT->value)
            && $user->school_id !== null
            && (int) $user->school_id === (int) $team->registration->school_id;
    }

    public function delete(User $user, Team $team): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }
}
