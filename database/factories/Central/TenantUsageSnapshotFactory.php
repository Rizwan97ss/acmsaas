<?php

namespace Database\Factories\Central;

use App\Models\Central\Tenant;
use App\Models\Central\TenantUsageSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantUsageSnapshot>
 */
class TenantUsageSnapshotFactory extends Factory
{
    protected $model = TenantUsageSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'captured_on' => now()->toDateString(),
            'schools' => 1,
            'students' => 100,
            'staff' => 10,
            'users' => 120,
        ];
    }
}
