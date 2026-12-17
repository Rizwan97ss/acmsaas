<?php

namespace Database\Factories\Central;

use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'plan_id' => Plan::factory(),
            'status' => 'active',
            'billing_interval' => 'annual',
            'quantity' => 100,
            'unit_price' => 1200,
            'minimum_price' => 4900,
            'currency' => 'USD',
            'current_period_start' => now(),
            'current_period_end' => now()->addYear(),
        ];
    }
}
