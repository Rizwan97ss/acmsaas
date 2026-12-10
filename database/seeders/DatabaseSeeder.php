<?php

namespace Database\Seeders;

use App\Multitenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Permissions and system roles are always synced. Demo schools and accounts
     * (with a known password) are only created outside production.
     */
    public function run(): void
    {
        // School data lives in each tenant's own database; the central database only
        // holds tenants and platform admins.
        if (! app(TenantManager::class)->initialized()) {
            $this->command?->error('Run the seeder inside a tenant, e.g. php artisan tenants:run --tenant=demo "db:seed" (or create one with tenants:create <slug> "<Name>" --demo).');

            return;
        }

        Artisan::call('rbac:sync');

        if (! app()->isProduction()) {
            $this->call([DemoSeeder::class, DemoSchoolDataSeeder::class, DemoActivitySeeder::class]);
        }
    }
}
