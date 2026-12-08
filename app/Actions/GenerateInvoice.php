<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CompetitionDivision;
use App\Enums\InvoiceStatus;
use App\Enums\RegistrationStatus;
use App\Models\Invoice;
use App\Models\PaymentAccount;
use App\Models\Registration;
use App\Services\PricingService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GenerateInvoice
{
    public function __construct(
        protected PricingService $pricingService
    ) {}

    /**
     * Generate official registration invoice with snapshot pricing items.
     */
    public function execute(Registration $registration, ?int $paymentAccountId = null): Invoice
    {
        $tournament = $registration->tournament;
        $teams = $registration->teams;

        if ($teams->isEmpty()) {
            throw ValidationException::withMessages([
                'teams' => 'Pendaftaran ini belum memiliki tim yang dipilih.',
            ]);
        }

        // Calculate pricing projection split by competition division
        $openCategoryCounts = [];
        $invitedCategoryCounts = [];
        foreach ($teams as $team) {
            if ($team->competition_division === CompetitionDivision::INVITED) {
                $invitedCategoryCounts[$team->category_id] = ($invitedCategoryCounts[$team->category_id] ?? 0) + 1;
            } else {
                $openCategoryCounts[$team->category_id] = ($openCategoryCounts[$team->category_id] ?? 0) + 1;
            }
        }

        $pricing = $this->pricingService->calculate($tournament->id, $openCategoryCounts, $invitedCategoryCounts);

        // Find payment account
        $paymentAccount = null;
        if ($paymentAccountId) {
            $paymentAccount = PaymentAccount::query()->find($paymentAccountId);
        }
        if (! $paymentAccount) {
            $paymentAccount = PaymentAccount::query()
                ->where('tournament_id', $tournament->id)
                ->where('is_active', true)
                ->first();
        }

        // Generate unique invoice number: INV-YEAR-RANDOM
        $invoiceNumber = sprintf('INV-%s-%s', date('Y'), strtoupper(Str::random(6)));

        /** @var Invoice $invoice */
        $invoice = $registration->invoices()->create([
            'payment_account_id' => $paymentAccount?->id,
            'invoice_number' => $invoiceNumber,
            'status' => InvoiceStatus::UNPAID,
            'subtotal' => $pricing['subtotal'],
            'discount_total' => $pricing['discount_total'],
            'deposit_total' => $pricing['deposit_total'],
            'final_amount' => $pricing['final_total'],
            'paid_amount' => 0,
            'issued_at' => now(),
            'due_at' => now()->addDays(7),
            'notes' => 'Invoice resmi pendaftaran Basketball Jamboree Kaina Indonesia 2027.',
        ]);

        // Save Team Registration Items
        foreach ($pricing['items'] as $item) {
            $invoice->items()->create([
                'item_type' => 'team_registration',
                'description' => sprintf('Biaya Pendaftaran Kategori %s (%d Tim)', $item['category_name'], $item['count']),
                'unit_price' => $item['unit_price'],
                'quantity' => $item['count'],
                'subtotal' => $item['subtotal'],
            ]);
        }

        // Save Cash Deposit Items
        foreach ($pricing['deposit_items'] as $depItem) {
            $invoice->items()->create([
                'item_type' => 'deposit',
                'description' => sprintf('Cash Deposit %s (%d Tim — Dikembalikan saat daftar ulang)', $depItem['category_name'], $depItem['count']),
                'unit_price' => $depItem['unit_price'],
                'quantity' => $depItem['count'],
                'subtotal' => $depItem['subtotal'],
            ]);
        }

        // Save Service Package Items
        $servicesSubtotal = 0;
        foreach ($registration->services as $regService) {
            $pkg = $regService->servicePackage;
            $pkgSubtotal = $pkg->unit_price * $regService->quantity;
            $servicesSubtotal += $pkgSubtotal;

            $invoice->items()->create([
                'item_type' => 'service_package',
                'description' => sprintf('Layanan: %s (%s)', $pkg->name, $pkg->unit),
                'unit_price' => $pkg->unit_price,
                'quantity' => $regService->quantity,
                'subtotal' => $pkgSubtotal,
            ]);
        }

        // Save Discounts
        foreach ($pricing['discounts'] as $disc) {
            $invoice->items()->create([
                'item_type' => 'discount',
                'description' => sprintf('Potongan: %s (%s)', $disc['name'], $disc['description']),
                'unit_price' => -1 * $disc['amount'],
                'quantity' => 1,
                'subtotal' => -1 * $disc['amount'],
            ]);
        }

        // Update final amount if services included
        if ($servicesSubtotal > 0) {
            $newSubtotal = $invoice->subtotal + $servicesSubtotal;
            $newFinal = max(0, $newSubtotal - $invoice->discount_total);
            $invoice->update([
                'subtotal' => $newSubtotal,
                'final_amount' => $newFinal,
            ]);
        }

        // Update registration status to CONFIRMED
        if ($registration->status === RegistrationStatus::LOI_SUBMITTED || $registration->status === RegistrationStatus::DRAFT) {
            $registration->update([
                'status' => RegistrationStatus::CONFIRMED,
            ]);
        }

        return $invoice->fresh(['items', 'paymentAccount', 'registration']);
    }
}
