<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\ClaimInvitation;
use App\Actions\GenerateInvitationPdf;
use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Registration;
use App\Models\Scopes\SchoolScope;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InvitationController extends Controller
{
    /**
     * Display the invitation landing page for the school.
     */
    public function show(string $token): View
    {
        /** @var Invitation $invitation */
        $invitation = Invitation::withoutGlobalScopes()
            ->with(['school', 'tournament'])
            ->where('token', $token)
            ->firstOrFail();

        // If newly opened by recipient, update status from SENT to OPENED
        if ($invitation->status === InvitationStatus::SENT) {
            $invitation->update([
                'status' => InvitationStatus::OPENED,
                'responded_at' => now(),
            ]);
        }

        return view('public.invitations.show', [
            'invitation' => $invitation,
            'school' => $invitation->school,
            'tournament' => $invitation->tournament,
        ]);
    }

    /**
     * Show the confirmation step before binding the account to the invited school.
     */
    public function start(string $token, ClaimInvitation $claimInvitation): View|RedirectResponse
    {
        /** @var Invitation $invitation */
        $invitation = Invitation::withoutGlobalScope(SchoolScope::class)
            ->with([
                'school' => fn ($query) => $query->withoutGlobalScope(SchoolScope::class),
                'tournament',
            ])
            ->where('token', $token)
            ->firstOrFail();

        /** @var User $user */
        $user = auth()->user();

        $evaluation = $claimInvitation->evaluate($invitation, $user);

        if ($evaluation['already_linked']) {
            $registration = Registration::withoutGlobalScope(SchoolScope::class)
                ->where('tournament_id', $invitation->tournament_id)
                ->where('school_id', $invitation->school_id)
                ->first();

            if ($registration === null || (int) $registration->invitation_id !== (int) $invitation->id) {
                $claimInvitation->execute($invitation, $user);
            }

            return redirect()
                ->route('portal.dashboard', ['tab' => 'loi'])
                ->with('success', 'Akun Anda sudah terhubung dengan '.$invitation->school->name.'.');
        }

        return view('public.invitations.start', [
            'invitation' => $invitation,
            'school' => $invitation->school,
            'tournament' => $invitation->tournament,
            'evaluation' => $evaluation,
        ]);
    }

    /**
     * Claim the invitation for the authenticated account.
     */
    public function claim(string $token, ClaimInvitation $claimInvitation): RedirectResponse
    {
        /** @var Invitation $invitation */
        $invitation = Invitation::withoutGlobalScope(SchoolScope::class)
            ->with([
                'school' => fn ($query) => $query->withoutGlobalScope(SchoolScope::class),
                'tournament',
            ])
            ->where('token', $token)
            ->firstOrFail();

        /** @var User $user */
        $user = auth()->user();

        $claimInvitation->execute($invitation, $user);

        return redirect()
            ->route('portal.dashboard', ['tab' => 'loi'])
            ->with('success', 'Akun Anda berhasil terhubung dengan '.$invitation->school->name.'. Silakan lengkapi konfirmasi LOI.');
    }

    /**
     * Download the official invitation letter PDF.
     */
    public function downloadPdf(string $token, GenerateInvitationPdf $generator): Response
    {
        /** @var Invitation $invitation */
        $invitation = Invitation::withoutGlobalScopes()
            ->with(['school', 'tournament'])
            ->where('token', $token)
            ->firstOrFail();

        $pdf = $generator->execute($invitation);

        $filename = 'Undangan-Jamboree-'.Str::slug($invitation->school->name).'.pdf';

        return $pdf->download($filename);
    }
}
