<?php

namespace App\Console\Commands\Localization;

use App\Console\Commands\Tenancy\TenantScope;
use App\Multitenancy\TenantManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * MySQL sorts and compares text by the column's collation. utf8mb4_0900_ai_ci (MySQL 8)
 * follows Unicode 9 for every script; the older utf8mb4_unicode_ci sorts many scripts
 * poorly. Converting rewrites every table, so it is a separate, planned step: check,
 * take a backup, convert during maintenance, then set DB_COLLATION so new tables match.
 */
#[Signature('db:collation {--convert : Convert the tables that differ (rewrites them; take a backup first)} {--tenant=* : Slugs (default: every tenant)}')]
#[Description('Check (or convert) that the central and tenant databases use utf8mb4_0900_ai_ci')]
class CheckCollation extends Command
{
    public const string TARGET = 'utf8mb4_0900_ai_ci';

    public function handle(TenantManager $manager): int
    {
        $differ = $this->database(DB::connection('central'), 'central');

        foreach (TenantScope::tenants(TenantScope::slugs($this->option('tenant'))) as $tenant) {
            try {
                $differ += $manager->run($tenant, fn (): int => $this->database(DB::connection('tenant'), $tenant->slug), force: true);
            } catch (Throwable $exception) {
                $this->components->error("{$tenant->slug}: could not be checked: {$exception->getMessage()}");
                $differ++;
            }
        }

        if ($differ > 0 && ! $this->option('convert')) {
            $this->components->warn('Convert with --convert during maintenance, after a backup. Then set DB_COLLATION='.self::TARGET.'.');
        }

        return $differ === 0 || $this->option('convert') ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Report, or convert, one database's tables. Returns how many differ.
     */
    private function database(Connection $connection, string $name): int
    {
        if ($connection->getDriverName() !== 'mysql' && $connection->getDriverName() !== 'mariadb') {
            $this->components->info("{$name}: not MySQL, nothing to check");

            return 0;
        }

        $collations = [];

        foreach ($connection->select('SELECT TABLE_NAME AS name, TABLE_COLLATION AS collation FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = ?', ['BASE TABLE']) as $row) {
            $row = (array) $row;
            $collations[(string) $row['name']] = (string) $row['collation'];
        }

        $tables = collect($collations)->reject(fn (string $collation): bool => $collation === self::TARGET);

        if ($tables->isEmpty()) {
            $this->components->info("{$name}: every table uses ".self::TARGET);

            return 0;
        }

        if (! $this->option('convert')) {
            $this->components->warn("{$name}: {$tables->count()} table(s) use another collation");
            $this->components->bulletList($tables->map(fn (string $collation, string $table): string => "{$table} ({$collation})")->values()->all());

            return $tables->count();
        }

        $connection->statement('ALTER DATABASE CHARACTER SET utf8mb4 COLLATE '.self::TARGET);
        $connection->statement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($tables->keys() as $table) {
                $connection->statement("ALTER TABLE `{$table}` CONVERT TO CHARACTER SET utf8mb4 COLLATE ".self::TARGET);
            }
        } finally {
            $connection->statement('SET FOREIGN_KEY_CHECKS = 1');
        }

        $this->components->info("{$name}: converted {$tables->count()} table(s)");

        return $tables->count();
    }
}
