<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ServicePackage;
use App\Models\User;

class ServicePackagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function view(User $user, ServicePackage $servicePackage): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }

    public function update(User $user, ServicePackage $servicePackage): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }

    public function delete(User $user, ServicePackage $servicePackage): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }
}
