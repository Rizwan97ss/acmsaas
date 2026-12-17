<?php

namespace Database\Factories\Central;

use App\Models\Central\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'slug' => fake()->unique()->slug(2),
            'price_per_student_year' => 1200,
            'minimum_monthly_price' => 4900,
            'currency' => 'USD',
            'billing_intervals' => ['monthly', 'annual'],
            'trial_days' => 14,
            'is_public' => true,
        ];
    }
}
