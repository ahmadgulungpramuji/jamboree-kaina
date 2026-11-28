<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Team;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDF;

class ExportRosterPdf
{
    /**
     * Render official team roster PDF sheet.
     */
    public function execute(Team $team): DomPDF
    {
        $team->loadMissing(['registration.school', 'category', 'players', 'officials', 'verifier']);

        /** @var DomPDF $pdf */
        $pdf = Pdf::loadView('pdf.roster', [
            'team' => $team,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf;
    }
}
