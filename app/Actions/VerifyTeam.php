<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\TeamStatus;
use App\Models\Team;
use App\Models\User;

class VerifyTeam
{
    /**
     * Approve team roster and set status to verified.
     */
    public function approve(Team $team, User $verifier): Team
    {
        $team->update([
            'status' => TeamStatus::VERIFIED,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'needs_review' => false,
            'review_reason' => null,
        ]);

        activity()
            ->performedOn($team)
            ->causedBy($verifier)
            ->withProperties([
                'action' => 'approve_team',
                'team_id' => $team->id,
                'category' => $team->category->name ?? $team->category_id,
            ])
            ->log('Menyetujui susunan pemain (roster) tim');

        return $team->fresh();
    }

    /**
     * Reject team roster with reason for revision.
     */
    public function reject(Team $team, User $verifier, string $reason): Team
    {
        $team->update([
            'status' => TeamStatus::REJECTED,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'needs_review' => true,
            'review_reason' => $reason,
        ]);

        activity()
            ->performedOn($team)
            ->causedBy($verifier)
            ->withProperties([
                'action' => 'reject_team',
                'team_id' => $team->id,
                'reason' => $reason,
            ])
            ->log('Menolak berkas susunan pemain tim');

        return $team->fresh();
    }
}
