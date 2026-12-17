<?php

namespace App\Console\Commands;

use App\Models\Central\Tenant;
use App\Models\Guardian;
use App\Multitenancy\TenantManager;
use App\Services\People\GuardianService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Ids repeat in every tenant, so the tenant must be named.
 */
#[Signature('guardians:merge {keep : Guardian id to keep} {duplicate : Guardian id to merge into it} {--tenant= : The tenant\'s slug} {--force : Do not ask for confirmation}')]
#[Description('Merge a duplicate guardian: moves student links and the portal account, then deletes the duplicate')]
class MergeGuardians extends Command
{
    public function handle(TenantManager $manager, GuardianService $guardians): int
    {
        $tenant = Tenant::query()->where('slug', (string) $this->option('tenant'))->first();

        if ($tenant === null) {
            $this->components->error('Name the tenant with --tenant=<slug>.');

            return self::FAILURE;
        }

        return $manager->run($tenant, function () use ($guardians): int {
            $keep = Guardian::query()->withoutGlobalScope('school')->find((int) $this->argument('keep'));
            $duplicate = Guardian::query()->withoutGlobalScope('school')->find((int) $this->argument('duplicate'));

            if ($keep === null || $duplicate === null || $keep->is($duplicate)) {
                $this->components->error('Give the ids of two different guardians that are not deleted.');

                return self::FAILURE;
            }

            $question = "Keep #{$keep->id} {$keep->full_name} and delete #{$duplicate->id} {$duplicate->full_name}?";

            if (! $this->option('force') && ! $this->components->confirm($question)) {
                return self::FAILURE;
            }

            $guardians->merge($keep, $duplicate);
            $this->components->info("Guardian #{$duplicate->id} was merged into #{$keep->id}.");

            return self::SUCCESS;
        });
    }
}
