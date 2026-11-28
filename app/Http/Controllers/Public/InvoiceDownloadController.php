<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\GenerateInvoicePdf;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class InvoiceDownloadController extends Controller
{
    /**
     * Download or stream invoice PDF.
     */
    public function downloadPdf(Invoice $invoice, GenerateInvoicePdf $generator): Response
    {
        Gate::authorize('view', $invoice);

        activity('invoice_download')
            ->performedOn($invoice)
            ->causedBy(auth()->user())
            ->withProperties([
                'ip' => request()->ip(),
                'invoice_number' => $invoice->invoice_number,
            ])
            ->log('Mengunduh dokumen invoice resmi');

        $pdf = $generator->execute($invoice);

        return $pdf->download(sprintf('Invoice-%s.pdf', $invoice->invoice_number));
    }
}
