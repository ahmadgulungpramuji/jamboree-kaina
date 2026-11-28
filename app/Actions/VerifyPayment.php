<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;

class VerifyPayment
{
    /**
     * Verify payment proof and update invoice status.
     */
    public function execute(Payment $payment, User $verifier): Payment
    {
        $invoice = $payment->invoice;

        $payment->update([
            'status' => PaymentStatus::VERIFIED,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'rejection_note' => null,
        ]);

        // Calculate total verified payments
        $totalVerified = (int) $invoice->payments()
            ->where('status', PaymentStatus::VERIFIED)
            ->sum('amount');

        $invoiceStatus = $totalVerified >= $invoice->final_amount
            ? InvoiceStatus::PAID
            : ($totalVerified > 0 ? InvoiceStatus::PARTIALLY_PAID : InvoiceStatus::UNPAID);

        $invoice->update([
            'paid_amount' => $totalVerified,
            'status' => $invoiceStatus,
        ]);

        activity()
            ->performedOn($payment)
            ->causedBy($verifier)
            ->withProperties([
                'action' => 'verify_payment',
                'amount' => $payment->amount,
                'invoice_status' => $invoiceStatus->value,
            ])
            ->log('Memverifikasi pembayaran transfer pendaftaran');

        return $payment->fresh(['invoice']);
    }

    /**
     * Reject payment proof with reason.
     */
    public function reject(Payment $payment, User $verifier, string $reason): Payment
    {
        $invoice = $payment->invoice;

        $payment->update([
            'status' => PaymentStatus::REJECTED,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'rejection_note' => $reason,
        ]);

        // Recalculate total verified payments
        $totalVerified = (int) $invoice->payments()
            ->where('status', PaymentStatus::VERIFIED)
            ->sum('amount');

        $invoiceStatus = $totalVerified >= $invoice->final_amount
            ? InvoiceStatus::PAID
            : ($totalVerified > 0 ? InvoiceStatus::PARTIALLY_PAID : InvoiceStatus::UNPAID);

        $invoice->update([
            'paid_amount' => $totalVerified,
            'status' => $invoiceStatus,
        ]);

        activity()
            ->performedOn($payment)
            ->causedBy($verifier)
            ->withProperties([
                'action' => 'reject_payment',
                'amount' => $payment->amount,
                'reason' => $reason,
            ])
            ->log('Menolak bukti transfer pendaftaran');

        return $payment->fresh(['invoice']);
    }
}
