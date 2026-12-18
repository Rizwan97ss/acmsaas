<?php

namespace App\Multitenancy;

use App\Models\Central\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Creates and drops tenant databases (and, on MySQL, a dedicated user per tenant that
 * can reach only its own database). Runs on the central connection, whose account
 * needs CREATE/DROP DATABASE and CREATE USER rights.
 */
class TenantDatabase
{
    public static function nameFor(string $slug): string
    {
        return (string) config('multitenancy.database.prefix').Str::replace('-', '_', $slug);
    }

    public static function sqlitePath(string $database): string
    {
        self::guardName($database);

        return rtrim((string) config('multitenancy.database.sqlite_path'), '/\\').DIRECTORY_SEPARATOR.$database.'.sqlite';
    }

    /**
     * Create the database (and user). Fills in the tenant's credentials; the caller saves.
     */
    public function create(Tenant $tenant): void
    {
        if ($tenant->database === null) {
            throw new TenantHasNoDatabase($tenant);
        }

        self::guardName($tenant->database);

        if ($this->driver() === 'sqlite') {
            $path = self::sqlitePath($tenant->database);
            File::ensureDirectoryExists(dirname($path));

            if (File::exists($path)) {
                throw new InvalidArgumentException("Database {$tenant->database} already exists.");
            }

            File::put($path, '');

            return;
        }

        $central = DB::connection('central');

        if ($central->selectOne('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?', [$tenant->database]) !== null) {
            throw new InvalidArgumentException("Database {$tenant->database} already exists.");
        }

        $collation = (string) config('database.connections.tenant.collation', 'utf8mb4_unicode_ci');

        if (preg_match('/^utf8mb4_\w+$/', $collation) !== 1) {
            throw new InvalidArgumentException("Collation {$collation} is not a utf8mb4 collation.");
        }

        $central->statement("CREATE DATABASE `{$tenant->database}` CHARACTER SET utf8mb4 COLLATE {$collation}");

        if (! config('multitenancy.database.separate_users')) {
            return;
        }

        $username = 't_'.Str::lower(Str::random(12));
        $password = Str::password(40, symbols: false);

        foreach ($this->hosts() as $host) {
            // Every value here is generated or validated (alphanumeric), never user input.
            $central->statement("CREATE USER '{$username}'@'{$host}' IDENTIFIED BY '{$password}'");
            $central->statement("GRANT ALL PRIVILEGES ON `{$tenant->database}`.* TO '{$username}'@'{$host}'");
        }

        $tenant->db_username = $username;
        $tenant->db_password = $password;
    }

    /**
     * Drop the database (and user). Safe to call when they no longer exist.
     */
    public function drop(Tenant $tenant): void
    {
        if ($tenant->database === null) {
            return;
        }

        self::guardName($tenant->database);

        if ($this->driver() === 'sqlite') {
            File::delete(self::sqlitePath($tenant->database));

            return;
        }

        $central = DB::connection('central');
        $central->statement("DROP DATABASE IF EXISTS `{$tenant->database}`");

        if ($tenant->db_username !== null) {
            foreach ($this->hosts() as $host) {
                if (preg_match('/^t_[a-z0-9]{12}$/', $tenant->db_username) === 1) {
                    $central->statement("DROP USER IF EXISTS '{$tenant->db_username}'@'{$host}'");
                }
            }
        }
    }

    private function driver(): string
    {
        return (string) config('multitenancy.database.driver');
    }

    /**
     * @return list<string>
     */
    private function hosts(): array
    {
        return array_values(array_filter(
            array_map('strval', (array) config('multitenancy.database.user_hosts')),
            fn (string $host): bool => preg_match('/^[A-Za-z0-9.%_-]{1,60}$/', $host) === 1,
        ));
    }

    /**
     * Database names are generated, but are still checked before going into SQL.
     */
    private static function guardName(string $database): void
    {
        if (preg_match('/^[a-z][a-z0-9_]{2,63}$/', $database) !== 1) {
            throw new InvalidArgumentException('Invalid tenant database name.');
        }
    }
}
