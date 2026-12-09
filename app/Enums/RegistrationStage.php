<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\Registration;
use App\Models\Team;

enum RegistrationStage: string
{
    case DRAFT = 'draft';
    case LOI_SUBMITTED = 'loi_submitted';
    case ROSTER_AND_DOCS = 'roster_and_docs';
    case AWAITING_PAYMENT = 'awaiting_payment';
    case READY_FOR_VERIFICATION = 'ready_for_verification';
    case VERIFIED = 'verified';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => '1. Draft / Belum LOI',
            self::LOI_SUBMITTED => '2. LOI Menunggu Konfirmasi',
            self::ROSTER_AND_DOCS => '3. Pengisian Roster & Berkas',
            self::AWAITING_PAYMENT => '4. Menunggu Pelunasan',
            self::READY_FOR_VERIFICATION => '5. Siap Verifikasi Final',
            self::VERIFIED => '6. Terverifikasi Final',
            self::CLOSED => '7. Ditolak / Mundur',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'gray',
            self::LOI_SUBMITTED => 'warning',
            self::ROSTER_AND_DOCS => 'info',
            self::AWAITING_PAYMENT => 'warning',
            self::READY_FOR_VERIFICATION => 'primary',
            self::VERIFIED => 'success',
            self::CLOSED => 'danger',
        };
    }

    public static function fromRegistration(Registration $registration): self
    {
        if (in_array($registration->status, [RegistrationStatus::REJECTED, RegistrationStatus::WITHDRAWN], true)) {
            return self::CLOSED;
        }

        if ($registration->status === RegistrationStatus::DRAFT) {
            return self::DRAFT;
        }

        if ($registration->status === RegistrationStatus::LOI_SUBMITTED) {
            return self::LOI_SUBMITTED;
        }

        $teams = $registration->teams;

        if ($teams->isEmpty() || ! self::allTeamsHaveApprovedDocs($teams->all())) {
            return self::ROSTER_AND_DOCS;
        }

        if ($registration->latestInvoice?->status !== InvoiceStatus::PAID) {
            return self::AWAITING_PAYMENT;
        }

        $allVerified = $teams->every(fn (Team $team): bool => $team->status === TeamStatus::VERIFIED);

        return $allVerified ? self::VERIFIED : self::READY_FOR_VERIFICATION;
    }

    /**
     * @param  array<int, Team>  $teams
     */
    private static function allTeamsHaveApprovedDocs(array $teams): bool
    {
        foreach ($teams as $team) {
            if (! in_array($team->status, [TeamStatus::ROSTER_SUBMITTED, TeamStatus::VERIFIED], true)) {
                return false;
            }

            $players = $team->players;
            $minPlayers = max(1, (int) ($team->category?->min_players ?? 1));
            if ($players->count() < $minPlayers) {
                return false;
            }

            foreach ($players as $player) {
                $approvedTypes = $player->documents
                    ->where('status', VerificationStatus::APPROVED)
                    ->pluck('type')
                    ->all();

                if (! in_array(DocumentType::BIRTH_CERT, $approvedTypes, true)
                    || ! in_array(DocumentType::REPORT_CARD, $approvedTypes, true)) {
                    return false;
                }
            }
        }

        return true;
    }
}
