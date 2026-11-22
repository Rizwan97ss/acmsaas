<?php

namespace Tests;

use App\Enums\TenantStatus;
use App\Models\Central\Tenant;
use App\Multitenancy\TenantManager;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /**
     * The tenant every test runs in (host testing.acmsaas.test), whose database is the
     * in-memory test database. Tests about tenancy itself create real extra tenants.
     */
    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate', ['--database' => 'central', '--path' => 'database/migrations/central']);

        $this->tenant = Tenant::query()->create([
            'name' => 'Testing Institute',
            'slug' => 'testing',
            'status' => TenantStatus::Active,
            'database' => 'acmsaas_t_testing',
            'branches_mode' => config('tenancy.mode') === 'multi' ? 'multi' : 'single',
        ]);
        $this->tenant->domains()->create(['domain' => 'testing.acmsaas.test', 'is_primary' => true]);

        app(TenantManager::class)->adopt($this->tenant);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
