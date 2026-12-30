<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $currency = fake()->randomElement(['IDR', 'USD']);
        $subtotal = $currency === 'IDR' ? 1500000 : 1200.00;
        $includeTax = false;
        $taxRate = 0.00;
        $taxAmount = 0.00;

        return [
            'user_id' => User::factory(),
            'invoice_number' => 'INV-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'invoice_date' => now()->toDateString(),
            'currency' => $currency,
            'status' => InvoiceStatus::Draft->value,
            'seller_name' => 'Rohmad Aditya',
            'seller_npwp' => '1234567890123456',
            'seller_address' => 'Jakarta, Indonesia',
            'buyer_name' => fake()->company(),
            'buyer_npwp' => null,
            'buyer_address' => fake()->address(),
            'notes' => null,
            'payment_terms' => 'BCA 555-509-3058 a/n ROHMAD ADITYA',
            'include_tax' => $includeTax,
            'tax_rate' => $taxRate,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $subtotal + $taxAmount,
        ];
    }
}
