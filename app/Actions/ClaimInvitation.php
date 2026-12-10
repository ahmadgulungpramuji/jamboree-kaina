<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\EntryPath;
use App\Enums\InvitationStatus;
use App\Enums\RegistrationStatus;
use App\Models\Invitation;
use App\Models\Registration;
use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bind a registrant account to the school referenced by an invitation link.
 *
 * The invitation token acts as the bearer credential: the school identity is
 * always taken from the invitation, never from the registrant's input.
 */
class ClaimInvitation
{
    /**
     * Evaluate whether the given account may claim the invitation.
     *
     * @return array{can_claim: bool, already_linked: bool, reason: ?string}
     */
    public function evaluate(Invitation $invitation, User $user): array
    {
        if (! $user->isRegistrant()) {
            return $this->blocked('Akun ini bukan akun pendaftar sekolah.');
        }

        if (in_array($invitation->status, [InvitationStatus::DECLINED, InvitationStatus::EXPIRED], true)) {
            return $this->blocked('Undangan ini sudah ditolak atau kedaluwarsa.');
        }

        $deadline = $invitation->tournament->loi_deadline;
        if ($deadline !== null && now()->isAfter($deadline)) {
            return $this->blocked(
                'Batas konfirmasi Letter of Intent (LOI) telah berakhir pada '.$deadline->translatedFormat('d F Y H:i').'.'
            );
        }

        $school = School::withoutGlobalScope(SchoolScope::class)->findOrFail($invitation->school_id);

        $currentSchool = $user->school_id
            ? School::withoutGlobalScope(SchoolScope::class)->find($user->school_id)
            : null;

        if ($currentSchool !== null && (int) $currentSchool->id === (int) $school->id) {
            return [
                'can_claim' => true,
                'already_linked' => true,
                'reason' => null,
            ];
        }

        if ($currentSchool !== null && ! $this->isPlaceholderSchool($currentSchool)) {
            return $this->blocked(sprintf(
                'Akun Anda terhubung ke %s. Tautan ini untuk %s. Hubungi panitia bila sekolah Anda perlu diubah.',
                $currentSchool->name,
                $school->name
            ));
        }

        $otherAccount = User::query()
            ->where('school_id', $school->id)
            ->whereKeyNot($user->getKey())
            ->exists();

        if ($otherAccount) {
            return $this->blocked(sprintf(
                '%s sudah memiliki akun pendaftar aktif. Hubungi panitia bila Anda perlu akses tambahan.',
                $school->name
            ));
        }

        return [
            'can_claim' => true,
            'already_linked' => false,
            'reason' => null,
        ];
    }

    /**
     * Claim the invitation for the given account and return its registration.
     */
    public function execute(Invitation $invitation, User $user): Registration
    {
        $evaluation = $this->evaluate($invitation, $user);

        if (! $evaluation['can_claim']) {
            throw ValidationException::withMessages([
                'invitation' => $evaluation['reason'] ?? 'Undangan ini tidak dapat diklaim.',
            ]);
        }

        return DB::transaction(function () use ($invitation, $user): Registration {
            $school = School::withoutGlobalScope(SchoolScope::class)->findOrFail($invitation->school_id);
            $previousSchoolId = $user->school_id;

            if ($previousSchoolId !== null && (int) $previousSchoolId !== (int) $school->id) {
                $this->discardPlaceholderSchool($invitation, (int) $previousSchoolId);
            }

            $user->update(['school_id' => $school->id]);
            $user->refresh();

            /** @var Registration $registration */
            $registration = Registration::withoutGlobalScope(SchoolScope::class)->firstOrCreate(
                [
                    'tournament_id' => $invitation->tournament_id,
                    'school_id' => $school->id,
                ],
                [
                    'status' => RegistrationStatus::DRAFT,
                    'entry_path' => EntryPath::INVITED,
                    'invitation_id' => $invitation->id,
                    'manager_name' => $user->name,
                    'manager_phone' => $user->phone ?? '',
                    'manager_email' => $user->email,
                ]
            );

            $registration->update([
                'invitation_id' => $invitation->id,
                'entry_path' => EntryPath::INVITED,
            ]);

            if ($invitation->status === InvitationStatus::DRAFT || $invitation->status === InvitationStatus::SENT) {
                $invitation->update([
                    'status' => InvitationStatus::OPENED,
                    'responded_at' => $invitation->responded_at ?? now(),
                ]);
            }

            activity()
                ->performedOn($invitation)
                ->causedBy($user)
                ->withProperties([
                    'registration_id' => $registration->id,
                    'school_id' => $school->id,
                ])
                ->log('Akun pendaftar mengklaim tautan undangan');

            return $registration;
        });
    }

    /**
     * @return array{can_claim: bool, already_linked: bool, reason: string}
     */
    private function blocked(string $reason): array
    {
        return [
            'can_claim' => false,
            'already_linked' => false,
            'reason' => $reason,
        ];
    }

    private function isPlaceholderSchool(School $school): bool
    {
        return str_starts_with((string) $school->name, 'Sekolah Belum Diisi');
    }

    /**
     * Remove the auto-generated placeholder school linked to a fresh account
     * when it has no meaningful registration data yet.
     */
    private function discardPlaceholderSchool(Invitation $invitation, int $schoolId): void
    {
        $placeholder = School::withoutGlobalScope(SchoolScope::class)->find($schoolId);

        if ($placeholder === null || ! $this->isPlaceholderSchool($placeholder)) {
            return;
        }

        $registration = Registration::withoutGlobalScope(SchoolScope::class)
            ->where('tournament_id', $invitation->tournament_id)
            ->where('school_id', $placeholder->id)
            ->first();

        if ($registration !== null && ! $this->isEmptyRegistration($registration)) {
            throw ValidationException::withMessages([
                'invitation' => 'Akun ini sudah memiliki data pendaftaran. Hubungi panitia untuk menggabungkan data sekolah Anda.',
            ]);
        }

        $registration?->forceDelete();

        User::query()
            ->where('school_id', $placeholder->id)
            ->update(['school_id' => null]);

        $placeholder->forceDelete();
    }

    private function isEmptyRegistration(Registration $registration): bool
    {
        return $registration->teams()->withoutGlobalScopes()->doesntExist()
            && $registration->services()->doesntExist()
            && $registration->documents()->doesntExist()
            && $registration->invoices()->doesntExist();
    }
}
