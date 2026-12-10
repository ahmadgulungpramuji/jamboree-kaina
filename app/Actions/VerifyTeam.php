<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\DocumentType;
use App\Enums\InvoiceStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\Registration;
use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class VerifyTeam
{
    /**
     * Return unmet prerequisites before a team can receive final verification.
     *
     * @return list<string>
     */
    public function unmetRequirements(Team $team): array
    {
        $team->loadMissing(['registration.latestInvoice', 'category', 'players.documents']);

        $errors = [];
        $registration = $team->registration;

        if (! $registration instanceof Registration) {
            $errors[] = 'Data pendaftaran sekolah tim ini tidak ditemukan atau sudah dihapus.';
        } else {
            if ($registration->status !== RegistrationStatus::CONFIRMED) {
                $errors[] = 'LOI pendaftaran sekolah belum berstatus Dikonfirmasi.';
            }

            if ($registration->latestInvoice?->status !== InvoiceStatus::PAID) {
                $errors[] = 'Tagihan/invoice pendaftaran belum berstatus Lunas.';
            }
        }

        if (! in_array($team->status, [TeamStatus::ROSTER_SUBMITTED, TeamStatus::VERIFIED], true)) {
            $errors[] = 'Roster tim belum diajukan untuk verifikasi.';
        }

        $players = $team->players;
        $category = $team->getRelationValue('category');
        $minPlayers = max(1, (int) ($category instanceof Category ? $category->min_players : 1));
        if ($players->count() < $minPlayers) {
            $errors[] = sprintf('Jumlah pemain (%d) belum memenuhi batas minimum kategori (%d orang).', $players->count(), $minPlayers);
        }

        foreach ($players as $player) {
            $approvedTypes = $player->documents
                ->where('status', VerificationStatus::APPROVED)
                ->pluck('type')
                ->all();

            $unapproved = [];
            if (! in_array(DocumentType::BIRTH_CERT, $approvedTypes, true)) {
                $unapproved[] = 'Akta Kelahiran';
            }
            if (! in_array(DocumentType::REPORT_CARD, $approvedTypes, true)) {
                $unapproved[] = 'Rapor / Kartu NISN';
            }

            if ($unapproved !== []) {
                $errors[] = sprintf(
                    'Berkas wajib pemain #%d %s (%s) belum diunggah dan disetujui panitia.',
                    $player->jersey_number,
                    $player->full_name,
                    implode(', ', $unapproved)
                );
            }
        }

        return $errors;
    }

    /**
     * Approve team roster and set status to verified.
     *
     * @throws ValidationException
     */
    public function approve(Team $team, User $verifier): Team
    {
        $unmet = $this->unmetRequirements($team);
        if ($unmet !== []) {
            throw ValidationException::withMessages([
                'team' => $unmet,
            ]);
        }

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
