<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDF;

class GenerateInvoicePdf
{
    /**
     * Render official invoice PDF document.
     */
    public function execute(Invoice $invoice): DomPDF
    {
        $invoice->loadMissing(['registration.school', 'paymentAccount', 'items']);

        /** @var DomPDF $pdf */
        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf;
    }
}
