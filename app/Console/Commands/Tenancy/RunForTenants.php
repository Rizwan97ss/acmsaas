<?php

namespace App\Console\Commands\Tenancy;

use App\Multitenancy\TenantManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Runs an artisan command once inside each active tenant (used by the scheduler).
 * A failure in one tenant is reported and the others still run.
 */
#[Signature('tenants:run {artisan : The command, e.g. "exams:close-overdue"} {--tenant=* : Slugs (default: every active tenant)}')]
#[Description('Run an artisan command in every tenant')]
class RunForTenants extends Command
{
    public function handle(TenantManager $manager): int
    {
        $command = (string) $this->argument('artisan');
        $failed = 0;

        foreach (TenantScope::tenants(TenantScope::slugs($this->option('tenant')), activeOnly: true) as $tenant) {
            try {
                $status = $manager->run($tenant, fn (): int => Artisan::call($command));
                $this->line("[{$tenant->slug}] ".trim(Artisan::output()));
                $failed += $status === 0 ? 0 : 1;
            } catch (Throwable $exception) {
                $failed++;
                $this->components->error("{$tenant->slug}: {$exception->getMessage()}");
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
