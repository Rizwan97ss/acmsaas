<?php

namespace Database\Factories\Central;

use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'slug' => 'school-'.fake()->unique()->numberBetween(1000, 999999),
            'status' => 'active',
            'database' => fn (array $attributes): string => 'acmsaas_t_'.str_replace('-', '_', $attributes['slug']),
            'branches_mode' => 'single',
        ];
    }
}
