<?php

namespace App\Console\Commands\Tenancy;

use App\Multitenancy\TenantManager;
use App\Multitenancy\TenantProvisioner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('tenants:migrate {--tenant=* : Slugs (default: every tenant)} {--sync-permissions : Also run rbac:sync}')]
#[Description('Run the application migrations in tenant databases')]
class MigrateTenants extends Command
{
    public function handle(TenantManager $manager, TenantProvisioner $provisioner): int
    {
        $failed = 0;

        foreach (TenantScope::tenants(TenantScope::slugs($this->option('tenant'))) as $tenant) {
            try {
                $manager->run($tenant, function () use ($provisioner): void {
                    $provisioner->artisan('migrate', ['--database' => 'tenant', '--force' => true]);

                    if ($this->option('sync-permissions')) {
                        $provisioner->artisan('rbac:sync');
                    }
                }, force: true);
                $this->components->info("{$tenant->slug}: migrated");
            } catch (Throwable $exception) {
                $failed++;
                $this->components->error("{$tenant->slug}: {$exception->getMessage()}");
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
