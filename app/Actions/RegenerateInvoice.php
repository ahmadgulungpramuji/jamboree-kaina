<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RegenerateInvoice
{
    public function __construct(
        protected GenerateInvoice $generateInvoice
    ) {}

    /**
     * Cancel old invoice and generate a new one with updated pricing rules (super_admin only).
     */
    public function execute(Invoice $oldInvoice, User $admin, string $reason): Invoice
    {
        if (! $admin->hasRole('super_admin')) {
            throw ValidationException::withMessages([
                'authorization' => 'Hanya Super Admin yang diizinkan menerbitkan ulang invoice.',
            ]);
        }

        if ($oldInvoice->status === InvoiceStatus::PAID) {
            throw ValidationException::withMessages([
                'status' => 'Invoice yang sudah lunas tidak dapat diterbitkan ulang.',
            ]);
        }

        // Mark old invoice as cancelled
        $oldInvoice->update([
            'status' => InvoiceStatus::CANCELLED,
            'notes' => sprintf('%s [Dibatalkan oleh %s karena: %s]', $oldInvoice->notes, $admin->name, $reason),
        ]);

        activity()
            ->performedOn($oldInvoice)
            ->causedBy($admin)
            ->withProperties([
                'action' => 'regenerate_invoice',
                'old_invoice_number' => $oldInvoice->invoice_number,
                'reason' => $reason,
            ])
            ->log('Menerbitkan ulang invoice tagihan');

        // Generate new invoice
        return $this->generateInvoice->execute(
            $oldInvoice->registration,
            $oldInvoice->payment_account_id
        );
    }
}
