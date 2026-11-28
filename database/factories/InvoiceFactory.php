<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\PaymentAccount;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $subtotal = $this->faker->numberBetween(1500000, 4500000);
        $discount = $this->faker->randomElement([0, 250000, 500000]);
        $final = max(0, $subtotal - $discount);

        return [
            'registration_id' => Registration::factory(),
            'payment_account_id' => PaymentAccount::factory(),
            'invoice_number' => 'INV-'.date('Y').'-'.strtoupper($this->faker->unique()->bothify('##??##')),
            'status' => InvoiceStatus::UNPAID,
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'final_amount' => $final,
            'paid_amount' => 0,
            'issued_at' => now(),
            'due_at' => now()->addDays(7),
            'notes' => 'Invoice tagihan turnamen resmi',
        ];
    }
}
