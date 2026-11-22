<?php

namespace App\Console\Commands\Tenancy;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Migrates the central (platform) database. Tenant databases use tenants:migrate.
 */
#[Signature('central:migrate {--fresh : Drop all central tables first}')]
#[Description('Run the central database migrations')]
class MigrateCentral extends Command
{
    public function handle(): int
    {
        return $this->call($this->option('fresh') ? 'migrate:fresh' : 'migrate', [
            '--database' => 'central',
            '--path' => 'database/migrations/central',
            '--force' => true,
        ]);
    }
}
