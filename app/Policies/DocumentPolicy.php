<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\Official;
use App\Models\Player;
use App\Models\Registration;
use App\Models\Team;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value]);
    }

    public function view(User $user, Document $document): bool
    {
        if ($user->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::COMMITTEE->value])) {
            return true;
        }

        // Check if registrant owns the school associated with this document
        $documentable = $document->documentable;
        if (! $documentable) {
            return false;
        }

        $schoolId = null;
        if ($documentable instanceof Registration) {
            $schoolId = $documentable->school_id;
        } elseif ($documentable instanceof Team) {
            $schoolId = Registration::withoutGlobalScopes()->where('id', $documentable->registration_id)->value('school_id');
        } elseif ($documentable instanceof Player || $documentable instanceof Official) {
            $team = Team::withoutGlobalScopes()->find($documentable->team_id);
            $schoolId = $team ? Registration::withoutGlobalScopes()->where('id', $team->registration_id)->value('school_id') : null;
        }

        $userSchoolId = $user->getAttributes()['school_id'] ?? null;

        return $user->hasRole(UserRole::REGISTRANT->value) && $userSchoolId !== null && (int) $userSchoolId === (int) $schoolId;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, Document $document): bool
    {
        return $this->view($user, $document);
    }
}
