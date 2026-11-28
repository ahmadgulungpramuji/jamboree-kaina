<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\GenerateInvitationPdf;
use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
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
