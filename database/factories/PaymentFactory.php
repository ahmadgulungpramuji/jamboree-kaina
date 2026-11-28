<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'payment_account_id' => PaymentAccount::factory(),
            'amount' => 1500000,
            'reference_number' => 'TRX'.strtoupper($this->faker->bothify('#####????')),
            'sender_bank' => 'Bank Mandiri',
            'sender_name' => $this->faker->name(),
            'paid_at' => now(),
            'proof_path' => 'payments/proof_dummy.jpg',
            'proof_disk' => 'private',
            'status' => PaymentStatus::PENDING,
            'verified_by' => null,
            'verified_at' => null,
            'rejection_note' => null,
        ];
    }
}
