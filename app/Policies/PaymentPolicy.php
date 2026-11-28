<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value, UserRole::REGISTRANT->value]);
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return true;
        }

        $userSchoolId = $user->getAttributes()['school_id'] ?? null;

        return $user->hasRole(UserRole::REGISTRANT->value) && $userSchoolId !== null && (int) $userSchoolId === $payment->invoice->registration->school_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Payment $payment): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->hasRole(UserRole::SUPER_ADMIN->value);
    }
}
