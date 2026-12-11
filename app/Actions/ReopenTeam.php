<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\TeamStatus;
use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReopenTeam
{
    /**
     * Reopen a rejected team back to draft so the registrant can fix the
     * roster and documents, then resubmit for verification.
     *
     * The previous rejection reason is kept on the team (visible in the
     * portal) until the roster is resubmitted; SubmitRoster clears it.
     *
     * @throws ValidationException When the team is not rejected.
     */
    public function execute(Team $team, User $actor): Team
    {
        if ($team->status !== TeamStatus::REJECTED) {
            throw ValidationException::withMessages([
                'team' => 'Tim hanya dapat dibuka kembali bila berstatus Berkas Ditolak.',
            ]);
        }

        $team->update([
            'status' => TeamStatus::DRAFT,
            'needs_review' => false,
        ]);

        activity()
            ->performedOn($team)
            ->causedBy($actor)
            ->withProperties([
                'action' => 'reopen_team',
                'team_id' => $team->id,
                'previous_review_reason' => $team->review_reason,
            ])
            ->log('Membuka kembali roster tim ke Draf');

        return $team->fresh();
    }
}
