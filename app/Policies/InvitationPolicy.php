<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value, UserRole::REGISTRANT->value]);
    }

    public function view(User $user, Invitation $invitation): bool
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return true;
        }

        return $user->hasRole(UserRole::REGISTRANT->value) && $user->school_id === $invitation->school_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function update(User $user, Invitation $invitation): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }
}
