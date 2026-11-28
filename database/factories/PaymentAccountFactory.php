<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PaymentAccount;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAccount>
 */
class PaymentAccountFactory extends Factory
{
    protected $model = PaymentAccount::class;

    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'bank_name' => 'Bank Mandiri',
            'account_number' => $this->faker->numerify('##############'),
            'account_holder' => 'Panitia Basketball Jamboree',
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
