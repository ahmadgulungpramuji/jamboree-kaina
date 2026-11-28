<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value, UserRole::REGISTRANT->value]);
    }

    public function view(User $user, Registration $registration): bool
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return true;
        }

        return $user->hasRole(UserRole::REGISTRANT->value) && $user->school_id === $registration->school_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Registration $registration): bool
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return true;
        }

        return $user->hasRole(UserRole::REGISTRANT->value) && $user->school_id === $registration->school_id;
    }

    public function delete(User $user, Registration $registration): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }
}
