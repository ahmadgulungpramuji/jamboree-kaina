<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Registration;
use App\Models\ServicePackage;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDF;

class ExportLoiPdf
{
    /**
     * Render official Letter of Intent (Bagian 6.1) PDF sheet.
     */
    public function execute(Registration $registration): DomPDF
    {
        $registration->loadMissing([
            'tournament',
            'school',
            'teams.category',
            'services.servicePackage',
        ]);

        $servicePackages = ServicePackage::query()
            ->where('tournament_id', $registration->tournament_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        /** @var DomPDF $pdf */
        $pdf = Pdf::loadView('pdf.loi', [
            'registration' => $registration,
            'servicePackages' => $servicePackages,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf;
    }
}
