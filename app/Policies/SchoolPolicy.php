<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;

class SchoolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value, UserRole::REGISTRANT->value]);
    }

    public function view(User $user, School $school): bool
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return true;
        }

        return $user->hasRole(UserRole::REGISTRANT->value) && $user->school_id === $school->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function update(User $user, School $school): bool
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return true;
        }

        return $user->hasRole(UserRole::REGISTRANT->value) && $user->school_id === $school->id;
    }

    public function delete(User $user, School $school): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }
}
