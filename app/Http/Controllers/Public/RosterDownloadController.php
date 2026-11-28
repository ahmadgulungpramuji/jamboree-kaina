<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\ExportRosterPdf;
use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\Response;

class RosterDownloadController extends Controller
{
    /**
     * Download or stream official team roster PDF.
     */
    public function downloadPdf(Team $team, ExportRosterPdf $generator): Response
    {
        // View authorization: school owner or admin
        $user = auth()->user();
        if ($user && ! $user->hasAnyRole(['super_admin', 'committee'])) {
            $userSchoolId = $user->getAttributes()['school_id'] ?? null;
            if (! $userSchoolId || (int) $userSchoolId !== (int) $team->registration->school_id) {
                abort(403, 'Anda tidak memiliki hak untuk mengunduh roster ini.');
            }
        }

        activity('roster_download')
            ->performedOn($team)
            ->causedBy(auth()->user())
            ->withProperties([
                'ip' => request()->ip(),
                'team_id' => $team->id,
            ])
            ->log('Mengunduh dokumen roster tim resmi');

        $pdf = $generator->execute($team);

        return $pdf->download(sprintf('Roster-Tim-%s-%s.pdf', $team->registration->school->name, $team->category->name ?? $team->id));
    }
}
