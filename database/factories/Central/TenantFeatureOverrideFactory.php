<?php

namespace Database\Factories\Central;

use App\Models\Central\Tenant;
use App\Models\Central\TenantFeatureOverride;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantFeatureOverride>
 */
class TenantFeatureOverrideFactory extends Factory
{
    protected $model = TenantFeatureOverride::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'feature' => fake()->unique()->slug(2),
            'is_enabled' => true,
        ];
    }
}
