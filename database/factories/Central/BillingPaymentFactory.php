<?php

namespace Database\Factories\Central;

use App\Models\Central\BillingInvoice;
use App\Models\Central\BillingPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillingPayment>
 */
class BillingPaymentFactory extends Factory
{
    protected $model = BillingPayment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'billing_invoice_id' => BillingInvoice::factory(),
            'tenant_id' => fn (array $attributes): ?string => BillingInvoice::query()->whereKey($attributes['billing_invoice_id'])->value('tenant_id'),
            'amount' => 120000,
            'currency' => 'USD',
            'method' => 'bank_transfer',
            'status' => 'succeeded',
            'paid_at' => now(),
        ];
    }
}
