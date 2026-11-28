<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    protected $model = InvoiceItem::class;

    public function definition(): array
    {
        $price = $this->faker->numberBetween(1000000, 2000000);
        $qty = 1;

        return [
            'invoice_id' => Invoice::factory(),
            'item_type' => 'team_registration',
            'description' => 'Biaya Pendaftaran Tim SMA Putra',
            'unit_price' => $price,
            'quantity' => $qty,
            'subtotal' => $price * $qty,
        ];
    }
}
