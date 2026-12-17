<?php

namespace Database\Factories\Central;

use App\Models\Central\BillingInvoice;
use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillingInvoice>
 */
class BillingInvoiceFactory extends Factory
{
    protected $model = BillingInvoice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'tenant_name' => fake()->company(),
            'number' => 'INV-'.fake()->unique()->numberBetween(1000, 999999),
            'status' => 'open',
            'currency' => 'USD',
            'subtotal' => 120000,
            'total' => 120000,
            'issued_at' => now(),
            'due_at' => now()->addDays(14),
        ];
    }
}
